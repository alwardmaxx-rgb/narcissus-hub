<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Sms\SmsService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = Booking::with('facility')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->ezee === 'missing', fn ($q) => $q->where('status', BookingStatus::Confirmed)->whereNull('ezee_reservation_no'))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('code', 'like', "%{$term}%")
                ->orWhere('guest_name', 'like', "%{$term}%")->orWhere('guest_phone', 'like', "%{$term}%")))
            ->latest()->paginate(30);

        return view('admin.bookings', compact('bookings'));
    }

    public function show(Booking $booking)
    {
        $booking->load('facility', 'payments.wallet', 'payments.reviewer', 'smsMessages');

        return view('admin.booking', compact('booking'));
    }

    public function linkEzee(Request $request, Booking $booking)
    {
        $data = $request->validate(['ezee_reservation_no' => 'required|string|max:50']);
        $booking->update($data);

        return back()->with('ok', 'تم ربط الحجز برقم eZee.');
    }

    public function cancel(Request $request, Booking $booking, SmsService $sms)
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        $booking->update(['status' => BookingStatus::Cancelled, 'notes' => trim($booking->notes."\nإلغاء: ".$data['reason'])]);
        $sms->send($booking->guest_phone, 'cancelled', "تم إلغاء حجزك {$booking->code}: {$data['reason']}. للتواصل: ".config('hotel.phone'), $booking);

        return back()->with('ok', 'تم إلغاء الحجز وإبلاغ الزائر.');
    }
}
