<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Wallet;
use App\Services\DeskService;
use App\Services\HousekeepingService;
use App\Services\PaymentService;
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

    public function confirm(Booking $booking, DeskService $desk)
    {
        $desk->confirm($booking);

        return back()->with('ok', "تم تأكيد الحجز {$booking->code} وإبلاغ الزائر.");
    }

    public function cancel(Request $request, Booking $booking, DeskService $desk)
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        $desk->cancel($booking, $data['reason']);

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

    public function store(Request $request, DeskService $desk)
    {
        $request->merge(['guest_phone' => DeskService::cleanPhone($request->input('guest_phone'))]);
        $data = $request->validate(DeskService::RULES + ['guest_phone' => DeskService::PHONE_RULES], DeskService::MESSAGES);
        $booking = $desk->book($data, $request->user());

        return redirect()->route('admin.bookings.show', $booking)->with('ok', DeskService::BOOKED[$data['payment_mode']]);
    }

    public function cash(Request $request, Booking $booking, PaymentService $payments)
    {
        $data = $request->validate(['amount' => 'required|integer|min:1']);
        $payments->recordCash($booking, (int) $data['amount'], $request->user());

        return back()->with('ok', 'تم تسجيل الدفعة النقدية.');
    }

    /** Change which room(s) a booking holds. */
    public function rooms(Request $request, Booking $booking, DeskService $desk)
    {
        $data = $request->validate($desk->roomRules($booking), DeskService::ROOM_MESSAGES);
        $desk->assignRooms($booking, $data['rooms'] ?? []);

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
