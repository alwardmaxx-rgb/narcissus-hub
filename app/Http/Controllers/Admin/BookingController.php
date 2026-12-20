<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Wallet;
use App\Services\BookingService;
use App\Services\HousekeepingService;
use App\Services\PaymentService;
use App\Services\PricingService;
use App\Services\Sms\SmsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = Booking::with('facility')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->ezee === 'missing', fn ($q) => $q->where('status', BookingStatus::Confirmed)->whereNull('ezee_reservation_no'))
            ->when($request->source, fn ($q, $s) => $q->where('source', $s))
            ->when($request->date, fn ($q, $d) => $q->whereDate('start_date', '<=', $d)->whereDate('end_date', '>=', $d))
            ->when($request->facility, fn ($q, $f) => $q->where('facility_id', $f))
            // Staff app tabs: today's arrivals and departures.
            ->when($request->arrive === 'today', fn ($q) => $q->where('status', BookingStatus::Confirmed)->whereDate('start_date', today()))
            ->when($request->leave === 'today', fn ($q) => $q->where('status', BookingStatus::Confirmed)->whereDate('end_date', today())->whereNull('checked_out_at'))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('code', 'like', "%{$term}%")
                ->orWhere('guest_name', 'like', "%{$term}%")->orWhere('guest_phone', 'like', "%{$term}%")))
            ->latest()->paginate(30);

        return view(\App\Support\StaffApp::view('admin.bookings'), compact('bookings'));
    }

    public function show(Booking $booking)
    {
        $booking->load('charges.user', 'serviceRequests', 'review', 'rooms', 'tasks.assignee', 'tasks.doneBy', 'facility', 'creator', 'payments.wallet', 'payments.reviewer', 'smsMessages');

        return view(\App\Support\StaffApp::view('admin.booking'), compact('booking'));
    }

    public function linkEzee(Request $request, Booking $booking)
    {
        $data = $request->validate(['ezee_reservation_no' => 'required|string|max:50']);
        $booking->update($data);

        return back()->with('ok', 'تم ربط الحجز برقم eZee.');
    }

    public function cancel(Request $request, Booking $booking, SmsService $sms, HousekeepingService $housekeeping)
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        $booking->update(['status' => BookingStatus::Cancelled, 'notes' => trim($booking->notes."\nإلغاء: ".$data['reason'])]);
        $housekeeping->onCancelled($booking);
        app(BookingService::class)->releaseCoupon($booking);
        $sms->send($booking->guest_phone, 'cancelled', "تم إلغاء حجزك {$booking->code}: {$data['reason']}. للتواصل: ".\App\Models\Setting::get('contact_phone'), $booking);

        return back()->with('ok', 'تم إلغاء الحجز وإبلاغ الزائر.');
    }

    /** Booking taken by phone or at the desk. */
    public function create(Request $request)
    {
        return view('admin.booking-create', [
            'facilities' => Facility::where('active', true)->orderBy('kind')->get(),
            'wallets' => Wallet::where('active', true)->get(),
            'prefill' => $request->only('facility_id', 'start_date'),
        ]);
    }

    public function store(Request $request, BookingService $bookings, PaymentService $payments, PricingService $pricing)
    {
        $request->merge(['guest_phone' => preg_replace('/[\s\-()]/', '', (string) $request->input('guest_phone'))]);
        $data = $request->validate([
            'facility_id' => 'required|exists:facilities,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'quantity' => 'required|integer|min:1|max:50',
            'guests' => 'required|integer|min:1|max:1000',
            'guest_name' => 'required|string|max:120',
            'guest_phone' => ['required', 'string', 'regex:/^(\+?967|00967)?0?7\d{8}$/'],
            'notes' => 'nullable|string|max:1000',
            'source' => 'required|in:phone,walkin',
            // hold = guest pays by wallet later (gets the payment SMS) · cash = paid now at the desk · arrival = confirmed, pays on arrival
            'payment_mode' => 'required|in:hold,cash,arrival',
            'cash_amount' => 'required_if:payment_mode,cash|nullable|integer|min:1',
            'coupon_code' => 'nullable|string|max:20',
            'wedding_date' => 'nullable|date|after:1950-01-01|before:+1 year',
            'birthday' => 'nullable|date|after:1920-01-01|before:today',
        ], ['guest_phone.regex' => 'أدخل رقم جوال يمني صحيح يبدأ بـ 7.', 'cash_amount.required_if' => 'أدخل المبلغ المستلم نقداً.']);

        $facility = Facility::where('active', true)->findOrFail($data['facility_id']);
        $data['end_date'] ??= $data['start_date'];
        if ($facility->isNightly() && $data['end_date'] <= $data['start_date']) {
            $data['end_date'] = CarbonImmutable::parse($data['start_date'])->addDay()->toDateString();
        }
        $data['created_by'] = $request->user()->id;
        $mode = $data['payment_mode'];

        $booking = DB::transaction(function () use ($bookings, $payments, $facility, $data, $mode, $request) {
            $booking = $bookings->hold($facility, $data, notify: $mode === 'hold');
            if ($mode === 'cash') {
                $payments->recordCash($booking, (int) $data['cash_amount'], $request->user());
            }

            return $booking->fresh();
        });

        if ($mode === 'arrival' || ($mode === 'cash' && $booking->status !== BookingStatus::Confirmed)) {
            // Staff vouch for the guest: no wallet payment needed to keep the unit.
            $bookings->confirm($booking);
        }

        return redirect()->route('admin.bookings.show', $booking)->with('ok', match ($mode) {
            'hold' => 'تم الحجز المؤقت وأُرسلت للزائر رسالة بأرقام المحافظ.',
            'cash' => 'تم الحجز وتسجيل الدفعة النقدية وتأكيده.',
            'arrival' => 'تم تأكيد الحجز، والدفع عند الوصول.',
        });
    }

    public function cash(Request $request, Booking $booking, PaymentService $payments)
    {
        $data = $request->validate(['amount' => 'required|integer|min:1']);
        $payments->recordCash($booking, (int) $data['amount'], $request->user());

        return back()->with('ok', 'تم تسجيل الدفعة النقدية.');
    }

    /** Change which room(s) a booking holds. */
    public function rooms(Request $request, Booking $booking, HousekeepingService $housekeeping)
    {
        $free = $housekeeping->freeRooms($booking)->pluck('id')->merge($booking->rooms()->pluck('rooms.id'));
        $data = $request->validate(['rooms' => 'array|max:'.$booking->quantity, 'rooms.*' => ['integer', \Illuminate\Validation\Rule::in($free->all())]],
            ['rooms.*.in' => 'هذه الغرفة محجوزة لضيف آخر في نفس الفترة.', 'rooms.max' => 'عدد الغرف أكبر من عدد الوحدات في الحجز.']);
        $booking->rooms()->sync($data['rooms'] ?? []);
        // Keep the prepare tasks pointing at the right rooms.
        $booking->tasks()->active()->where('type', 'prepare')->update(['status' => 'cancelled']);
        if ($booking->status === BookingStatus::Confirmed) {
            $booking->tasks()->where('type', 'prepare')->where('status', 'cancelled')->delete();
            $housekeeping->onConfirmed($booking->fresh());
        }

        return back()->with('ok', 'تم تحديث الغرف المحجوزة.');
    }

    public function checkOut(Booking $booking, HousekeepingService $housekeeping)
    {
        abort_unless($booking->status === BookingStatus::Confirmed, 422);
        $housekeeping->checkOut($booking);

        return back()->with('ok', 'تم تسجيل الخروج وأُرسلت مهمة التنظيف للموظفين.');
    }

    public function checkIn(Booking $booking, \App\Services\GuestService $guests)
    {
        $guests->checkIn($booking);

        return back()->with('ok', 'تم تسجيل الدخول وأُرسلت للضيف رسالة الترحيب ورقم الواي فاي ورابط الخدمات.');
    }

    /** Extra on the room bill (minibar, laundry...). */
    public function charge(Request $request, Booking $booking)
    {
        $data = $request->validate(['description' => 'required|string|max:150', 'amount' => 'required|integer|min:1']);
        $booking->charges()->create($data + ['user_id' => $request->user()->id]);

        return back()->with('ok', 'أُضيف المبلغ إلى فاتورة الغرفة.');
    }

    /** The guest's ID photo from private storage (never public). */
    public function idFile(Booking $booking)
    {
        abort_unless($booking->id_file && \Illuminate\Support\Facades\Storage::disk('local')->exists($booking->id_file), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($booking->id_file, null, ['Cache-Control' => 'no-store, private']);
    }
}
