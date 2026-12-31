<?php

namespace App\Http\Controllers\Api\Staff;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\Room;
use App\Services\DeskService;
use App\Services\GuestService;
use App\Services\HousekeepingService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Staff app: bookings for the front desk (and read-only for the accountant). */
class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = Booking::with('facility', 'rooms')
            ->when($request->query('tab') === 'arrive', fn ($q) => $q->where('status', BookingStatus::Confirmed)->whereDate('start_date', today()))
            ->when($request->query('tab') === 'leave', fn ($q) => $q->where('status', BookingStatus::Confirmed)->whereDate('end_date', today())->whereNull('checked_out_at'))
            ->when($request->query('tab') === 'ezee', fn ($q) => $q->where('status', BookingStatus::Confirmed)->whereNull('ezee_reservation_no'))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('code', 'like', "%{$term}%")
                ->orWhere('guest_name', 'like', "%{$term}%")->orWhere('guest_phone', 'like', "%{$term}%")))
            ->latest()->latest('id')->paginate(30);

        return response()->json([
            'bookings' => collect($page->items())->map(fn (Booking $booking): array => $this->summary($booking)),
            'page' => $page->currentPage(),
            'more' => $page->hasMorePages(),
            'total' => $page->total(),
        ]);
    }

    public function show(Request $request, Booking $booking): JsonResponse
    {
        return $this->detail($request, $booking);
    }

    /** What can be booked at the desk. */
    public function options(): JsonResponse
    {
        return response()->json(['facilities' => Facility::where('active', true)->orderBy('kind')->get()->map(fn (Facility $f): array => [
            'id' => $f->id, 'name' => $f->name, 'kind' => Facility::KINDS[$f->kind] ?? $f->kind, 'price' => $f->price,
            'price_unit' => $f->price_unit, 'max_guests' => $f->max_guests, 'deposit_percent' => $f->deposit_percent,
        ])]);
    }

    public function store(Request $request, DeskService $desk): JsonResponse
    {
        $request->merge(['guest_phone' => DeskService::cleanPhone($request->input('guest_phone'))]);
        $data = $request->validate(DeskService::RULES + ['guest_phone' => DeskService::PHONE_RULES], DeskService::MESSAGES);

        return $this->detail($request, $desk->book($data, $request->user()), DeskService::BOOKED[$data['payment_mode']], 201);
    }

    public function checkIn(Request $request, Booking $booking, GuestService $guests): JsonResponse
    {
        $guests->checkIn($booking);

        return $this->detail($request, $booking, 'تم تسجيل الدخول وأُرسلت للضيف رسالة الترحيب.');
    }

    public function checkOut(Request $request, Booking $booking, HousekeepingService $housekeeping): JsonResponse
    {
        abort_unless($booking->status === BookingStatus::Confirmed, 422, 'الحجز غير مؤكد.');
        $housekeeping->checkOut($booking);

        return $this->detail($request, $booking, 'تم تسجيل الخروج ووصلت مهمة التنظيف للطاقم.');
    }

    public function linkEzee(Request $request, Booking $booking): JsonResponse
    {
        $booking->update($request->validate(['ezee_reservation_no' => 'required|string|max:50']));

        return $this->detail($request, $booking, 'تم حفظ رقم eZee.');
    }

    public function cash(Request $request, Booking $booking, PaymentService $payments): JsonResponse
    {
        $data = $request->validate(['amount' => 'required|integer|min:1']);
        $payments->recordCash($booking, (int) $data['amount'], $request->user());

        return $this->detail($request, $booking, 'تم تسجيل الدفعة النقدية.');
    }

    public function charge(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate(['description' => 'required|string|max:150', 'amount' => 'required|integer|min:1']);
        $booking->charges()->create($data + ['user_id' => $request->user()->id]);

        return $this->detail($request, $booking, 'أُضيف المبلغ إلى فاتورة الغرفة.');
    }

    public function rooms(Request $request, Booking $booking, DeskService $desk): JsonResponse
    {
        $data = $request->validate($desk->roomRules($booking), DeskService::ROOM_MESSAGES);
        $desk->assignRooms($booking, $data['rooms'] ?? []);

        return $this->detail($request, $booking, 'تم تحديث الغرف المحجوزة.');
    }

    public function confirm(Request $request, Booking $booking, DeskService $desk): JsonResponse
    {
        $desk->confirm($booking);

        return $this->detail($request, $booking, 'تم تأكيد الحجز وإبلاغ الزائر.');
    }

    public function cancel(Request $request, Booking $booking, DeskService $desk): JsonResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        abort_unless($this->isLive($booking), 422, 'هذا الحجز ملغي أو منتهٍ من قبل.');
        $desk->cancel($booking, $data['reason']);

        return $this->detail($request, $booking, 'تم إلغاء الحجز وإبلاغ الزائر.');
    }

    private function isLive(Booking $booking): bool
    {
        return in_array($booking->status->value, BookingStatus::holding(), true) && ! $booking->checked_out_at;
    }

    private function detail(Request $request, Booking $booking, ?string $message = null, int $status = 200): JsonResponse
    {
        $booking = $booking->fresh(['facility', 'rooms', 'payments.wallet', 'payments.reviewer', 'charges']);
        $manage = $request->user()->hasPermission('bookings.manage');

        return response()->json([
            'message' => $message,
            'booking' => $this->summary($booking) + [
                'source' => Booking::SOURCES[$booking->source] ?? $booking->source,
                'notes' => $booking->notes,
                'bill_total' => $booking->billTotal(),
                'remaining' => $booking->remaining(),
                'due_now' => $booking->amount_due_now,
                'arrival_time' => $booking->arrival_time,
                'precheckin' => $booking->precheckin_at !== null,
                'live' => $this->isLive($booking),
                'can_confirm' => $booking->status->canConfirm(),
                'payments' => $booking->payments->map(fn (Payment $p): array => [
                    'id' => $p->id, 'wallet' => $p->wallet?->name ?? 'نقداً في الاستقبال', 'ref' => $p->wallet_id ? $p->transaction_ref : null,
                    'amount' => $p->amount, 'status' => $p->status, 'reviewer' => $p->reviewer?->name, 'reject_reason' => $p->reject_reason,
                    'at' => $p->created_at?->toIso8601String(),
                ]),
                'charges' => $booking->charges->map(fn (BookingCharge $c): array => ['description' => $c->description, 'amount' => $c->amount]),
                'free_rooms' => $manage && $this->isLive($booking)
                    ? app(HousekeepingService::class)->freeRooms($booking)->merge($booking->rooms)->unique('id')->sortBy('number', SORT_NATURAL)->values()
                        ->map(fn (Room $r): array => ['id' => $r->id, 'number' => $r->number, 'status' => $r->status])
                    : [],
            ],
        ], $status);
    }

    /** @return array<string, mixed> */
    private function summary(Booking $booking): array
    {
        return [
            'code' => $booking->code, 'guest_name' => $booking->guest_name, 'guest_phone' => $booking->guest_phone,
            'status' => $booking->status->value, 'status_label' => $booking->status->label(),
            'facility' => $booking->facility->name, 'quantity' => $booking->quantity, 'guests' => $booking->guests,
            'nightly' => $booking->facility->isNightly(),
            'start_date' => $booking->start_date->toDateString(), 'end_date' => $booking->end_date->toDateString(),
            'total' => $booking->total, 'amount_paid' => $booking->amount_paid, 'ezee' => $booking->ezee_reservation_no,
            'checked_in_at' => $booking->checked_in_at?->toIso8601String(), 'checked_out_at' => $booking->checked_out_at?->toIso8601String(),
            'rooms' => $booking->rooms->map(fn (Room $r): array => ['id' => $r->id, 'number' => $r->number]),
        ];
    }
}
