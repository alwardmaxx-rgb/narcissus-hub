<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Facility;
use App\Models\Setting;
use App\Models\Wallet;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicBookingController extends Controller
{
    /** Small public settings used by every website page (announcement bar) and the booking page. */
    public function site(): JsonResponse
    {
        $s = Setting::all_values();

        return response()->json([
            'online_booking' => $s['online_booking'] === '1',
            'booking_notice' => $s['booking_notice'] ?: null,
            'announcement' => $s['announcement_enabled'] === '1' && $s['announcement_text']
                ? ['text' => $s['announcement_text'], 'link' => $s['announcement_link'] ?: null] : null,
            'whatsapp' => $s['whatsapp'],
        ])->header('Cache-Control', 'public, max-age=60');
    }

    public function facilities(): JsonResponse
    {
        return response()->json([
            'online_booking' => Setting::onlineBooking(),
            'occasions' => Setting::get('occasions_enabled') === '1' ? ['percent' => (int) Setting::get('anniversary_percent')] : null,
            'booking_notice' => Setting::get('booking_notice') ?: null,
            'facilities' => Facility::where('active', true)->orderBy('kind')->get()
                ->map(fn (Facility $f) => [
                    'id' => $f->id, 'kind' => $f->kind, 'kind_label' => Facility::KINDS[$f->kind] ?? $f->kind,
                    'name' => $f->name, 'description' => $f->description, 'price' => $f->price,
                    'price_unit' => $f->price_unit, 'deposit_percent' => $f->deposit_percent, 'max_guests' => $f->max_guests,
                    'content' => $f->content(),
                ]),
            'wallets' => Wallet::where('active', true)->get(['id', 'code', 'name', 'merchant_number', 'merchant_name']),
        ]);
    }

    public function quote(Request $request, AvailabilityService $availability, PricingService $pricing): JsonResponse
    {
        $data = $request->validate([
            'facility_id' => 'required|exists:facilities,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'quantity' => 'nullable|integer|min:1|max:50',
            'guests' => 'nullable|integer|min:1|max:1000',
            'coupon_code' => 'nullable|string|max:20',
            'guest_phone' => 'nullable|string|max:20',
        ]);
        $facility = Facility::where('active', true)->findOrFail($data['facility_id']);
        $coupon = Coupon::usable($data['coupon_code'] ?? null, $data['guest_phone'] ?? null);
        $start = CarbonImmutable::parse($data['start_date']);
        $end = CarbonImmutable::parse($data['end_date'] ?? $data['start_date']);
        if ($facility->isNightly() && $end->lte($start)) {
            $end = $start->addDay();
        }
        $quantity = (int) ($data['quantity'] ?? 1);

        return response()->json([
            'available' => $availability->freeUnits($facility, $start, $end) >= $quantity,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'coupon' => filled($data['coupon_code'] ?? null)
                ? ($coupon ? ['valid' => true, 'percent' => $coupon->percent, 'label' => $coupon->label()] : ['valid' => false, 'message' => 'الكود غير صالح لهذا الرقم أو منتهي.'])
                : null,
        ] + $pricing->quote($facility, $start, $end, $quantity, (int) ($data['guests'] ?? 1), $coupon?->percent ?? 0, $coupon?->freeNights() ?? 0));
    }

    public function store(Request $request, BookingService $bookings): JsonResponse
    {
        abort_unless(Setting::onlineBooking(), 422, 'الحجز من الموقع متوقف مؤقتاً. تواصل معنا عبر واتساب أو الهاتف.');
        $request->merge(['guest_phone' => preg_replace('/[\s\-()]/', '', (string) $request->input('guest_phone'))]);
        $data = $request->validate([
            'facility_id' => 'required|exists:facilities,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'quantity' => 'nullable|integer|min:1|max:50',
            'guests' => 'nullable|integer|min:1|max:1000',
            'guest_name' => 'required|string|max:120',
            'guest_phone' => ['required', 'string', 'regex:/^(\+?967|00967)?0?7\d{8}$/'],
            'notes' => 'nullable|string|max:1000',
            'coupon_code' => 'nullable|string|max:20',
            'wedding_date' => 'nullable|date|after:1950-01-01|before:+1 year',
            'birthday' => 'nullable|date|after:1920-01-01|before:today',
        ], ['guest_phone.regex' => 'أدخل رقم جوال يمني صحيح يبدأ بـ 7.', 'wedding_date.before' => 'تاريخ الزواج غير صحيح.', 'birthday.before' => 'تاريخ الميلاد غير صحيح.']);
        if (Setting::get('occasions_enabled') !== '1') {
            unset($data['wedding_date'], $data['birthday']);
        }

        $facility = Facility::where('active', true)->findOrFail($data['facility_id']);
        $booking = $bookings->hold($facility, $data);

        return response()->json($this->present($booking), 201);
    }

    public function show(Booking $booking): JsonResponse
    {
        return response()->json($this->present($booking));
    }

    public function pay(Request $request, Booking $booking, PaymentService $payments): JsonResponse
    {
        $data = $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
            'transaction_ref' => 'required|string|max:64',
            'amount' => 'required|integer|min:1',
            'payer_phone' => 'nullable|string|max:20',
        ]);
        $wallet = Wallet::where('active', true)->findOrFail($data['wallet_id']);
        $payment = $payments->submit($booking, $wallet, $data);

        return response()->json(['payment_status' => $payment->status] + $this->present($booking->fresh()));
    }

    private function present(Booking $booking): array
    {
        $booking->loadMissing('facility');

        return [
            'code' => $booking->code,
            'status' => $booking->status->value,
            'status_label' => $booking->status->label(),
            'facility' => $booking->facility->name,
            'instructions' => $booking->facility->content()['instructions'],
            'start_date' => $booking->start_date->toDateString(),
            'end_date' => $booking->end_date->toDateString(),
            'total' => $booking->total,
            'discount' => $booking->discount,
            'amount_due_now' => $booking->amount_due_now,
            'amount_paid' => $booking->amount_paid,
            'hold_expires_at' => $booking->hold_expires_at?->toIso8601String(),
        ];
    }
}
