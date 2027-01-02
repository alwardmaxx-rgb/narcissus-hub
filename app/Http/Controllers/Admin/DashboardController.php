<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Payment;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(AvailabilityService $availability)
    {
        // Restaurant and housekeeping staff have no office panel: send them to their own page.
        $user = auth()->user();
        if (\App\Support\StaffApp::active()) {
            return redirect(\App\Support\StaffApp::home($user));
        }
        if (! $user->hasPermission('admin.panel')) {
            return redirect()->route($user->homeRoute());
        }

        $today = CarbonImmutable::today();
        $confirmed = fn () => Booking::with('facility')->where('status', BookingStatus::Confirmed);

        $arrivals = $confirmed()->whereDate('start_date', $today)->orderBy('guest_name')->get();
        $departures = $confirmed()->whereDate('end_date', $today)->whereColumn('end_date', '>', 'start_date')->get();
        $upcoming = $confirmed()->whereDate('start_date', '>', $today)->whereDate('start_date', '<=', $today->addDays(7))
            ->orderBy('start_date')->limit(20)->get();

        $revenue = fn ($from) => (int) Payment::where('status', 'verified')->where('reviewed_at', '>=', $from)->sum('amount');

        // Collected per day for the last two weeks (read only, for the chart).
        $collected = Payment::where('status', 'verified')->where('reviewed_at', '>=', $today->subDays(13))->get(['amount', 'reviewed_at'])
            ->groupBy(fn (Payment $p) => CarbonImmutable::parse($p->reviewed_at)->toDateString())->map->sum('amount');
        $daily = collect(range(13, 0))->map(fn (int $ago) => ['day' => $today->subDays($ago), 'amount' => (int) ($collected[$today->subDays($ago)->toDateString()] ?? 0)]);

        $occupancy = Facility::where('active', true)->orderBy('kind')->get()->map(function (Facility $f) use ($availability, $today) {
            $end = $f->isNightly() ? $today->addDay() : $today;
            $free = $availability->freeUnits($f, $today, $end);

            return ['facility' => $f, 'used' => $f->units - $free, 'units' => $f->units];
        });

        return view('admin.dashboard', [
            'arrivals' => $arrivals,
            'departures' => $departures,
            'upcoming' => $upcoming,
            'occupancy' => $occupancy,
            'daily' => $daily,
            'stats' => [
                'pending_reviews' => Payment::where('status', 'submitted')->count(),
                'awaiting_payment' => Booking::where('status', BookingStatus::PendingPayment)->count(),
                'awaiting_confirmation' => Booking::where('status', BookingStatus::AwaitingConfirmation)->count(),
                'awaiting_ezee' => Booking::where('status', BookingStatus::Confirmed)->whereNull('ezee_reservation_no')->count(),
                'revenue_today' => $revenue($today),
                'revenue_month' => $revenue($today->startOfMonth()),
                'staff_tasks' => \App\Models\StaffTask::active()->whereDate('due_date', '<=', $today)->count(),
                'bookings_today' => Booking::whereDate('created_at', $today)->count(),
            ],
        ]);
    }

    /** Free units per facility per day, two weeks at a time. */
    public function calendar(Request $request, AvailabilityService $availability)
    {
        $from = CarbonImmutable::parse($request->query('from', 'today'))->startOfDay();
        $days = collect(range(0, 13))->map(fn ($i) => $from->addDays($i));

        $rows = Facility::where('active', true)->orderBy('kind')->get()->map(fn (Facility $f) => [
            'facility' => $f,
            'free' => $days->map(fn ($d) => $availability->freeUnits($f, $d, $f->isNightly() ? $d->addDay() : $d)),
        ]);

        return view('admin.calendar', compact('from', 'days', 'rows'));
    }
}
