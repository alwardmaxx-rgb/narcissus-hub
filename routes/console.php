<?php

use App\Services\BookingService;
use App\Services\HousekeepingService;
use App\Services\OccasionService;
use App\Services\ReminderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bookings:expire-holds', function (BookingService $bookings) {
    $this->info('Expired: '.$bookings->expireHolds());
})->purpose('Release unpaid website bookings whose hold time ran out');

Artisan::command('sms:reminders', function (ReminderService $reminders) {
    $r = $reminders->sendDue();
    $this->info("Arrival reminders: {$r['arrivals']}, checkout reminders: {$r['checkouts']}");
})->purpose('Send arrival and checkout reminders');

Artisan::command('housekeeping:checkout', function (HousekeepingService $housekeeping) {
    $this->info('Checked out: '.$housekeeping->autoCheckOut());
})->purpose('Check out stays past their departure time and create cleaning tasks');

Artisan::command('occasions:remind', function (OccasionService $occasions) {
    $r = $occasions->sendDue();
    $this->info("Anniversary: day before {$r['before']}, on the day {$r['day']}");
})->purpose('Wedding anniversary greetings with a discount code');

// On Hostinger shared hosting one cron entry runs all of these:
// * * * * * cd /home/USER/narcissus-hub && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('bookings:expire-holds')->everyMinute()->withoutOverlapping();
Schedule::command('sms:reminders')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('housekeeping:checkout')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('occasions:remind')->everyFifteenMinutes()->withoutOverlapping();
