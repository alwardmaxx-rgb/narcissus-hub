<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Setting;
use App\Models\StaffTask;
use App\Models\User;
use App\Services\Sms\SmsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rooms, room holds and housekeeping tasks.
 * A confirmed booking takes specific room(s) so nobody else is given them, and staff get a
 * "prepare" task for the arrival day. Check-out turns the room dirty and creates a "clean" task.
 */
class HousekeepingService
{
    public function __construct(private SmsService $sms) {}

    /** Rooms of the booking's facility not held by another overlapping booking. */
    public function freeRooms(Booking $booking): Collection
    {
        $facility = $booking->facility;
        $start = $booking->start_date->toDateString();
        $end = $booking->end_date->toDateString();

        $busy = DB::table('booking_room')
            ->join('bookings', 'bookings.id', '=', 'booking_room.booking_id')
            ->where('bookings.id', '!=', $booking->id)
            ->whereIn('bookings.status', BookingStatus::holding())
            ->whereNull('bookings.checked_out_at')
            ->where(fn ($q) => $facility->isNightly()
                ? $q->where('bookings.start_date', '<', $end)->where('bookings.end_date', '>', $start)
                : $q->where('bookings.start_date', '<=', $end)->where('bookings.end_date', '>=', $start))
            ->pluck('booking_room.room_id');

        return $facility->rooms()->where('active', true)->where('status', '!=', 'maintenance')
            ->whereNotIn('id', $busy)->get()
            // Ready rooms first, then by number.
            ->sortBy(fn (Room $r) => [$r->status === 'ready' ? 0 : 1, $r->number])->values();
    }

    /** Hold rooms for a confirmed booking and create the prepare task(s). Safe to call twice. */
    public function onConfirmed(Booking $booking): void
    {
        $booking->loadMissing('facility');
        $missing = $booking->quantity - $booking->rooms()->count();
        if ($missing > 0 && $booking->facility->rooms()->exists()) {
            $booking->rooms()->attach($this->freeRooms($booking)->take($missing)->pluck('id'));
        }

        if ($booking->tasks()->where('type', 'prepare')->exists()) {
            return;
        }

        $rooms = $booking->rooms()->get();
        $guest = "{$booking->guest_name} ({$booking->guests} شخص)";
        if ($rooms->isEmpty()) {
            $this->createTask([
                'type' => 'prepare', 'booking_id' => $booking->id, 'facility_id' => $booking->facility_id,
                'title' => "تجهيز {$booking->facility->name} لـ {$guest}", 'due_date' => $booking->start_date,
                'notes' => $booking->notes,
            ]);
        }
        foreach ($rooms as $room) {
            $this->createTask([
                'type' => 'prepare', 'booking_id' => $booking->id, 'room_id' => $room->id, 'facility_id' => $booking->facility_id,
                'title' => "تجهيز {$room->number} لـ {$guest}", 'due_date' => $booking->start_date, 'notes' => $booking->notes,
            ]);
        }
    }

    /** Release rooms and drop open tasks of a booking that will not happen. */
    public function onCancelled(Booking $booking): void
    {
        $booking->rooms()->detach();
        $booking->tasks()->active()->where('type', 'prepare')->update(['status' => 'cancelled']);
    }

    /** Guest left: rooms become dirty and a clean task is created for each. */
    public function checkOut(Booking $booking): void
    {
        if ($booking->checked_out_at) {
            return;
        }
        $booking->update(['checked_out_at' => now()]);
        $booking->tasks()->active()->where('type', 'prepare')->update(['status' => 'cancelled']);

        $rooms = $booking->rooms()->get();
        if ($rooms->isEmpty()) {
            $this->createTask([
                'type' => 'clean', 'booking_id' => $booking->id, 'facility_id' => $booking->facility_id,
                'title' => "تنظيف {$booking->facility->name} بعد خروج {$booking->guest_name}", 'due_date' => today(),
            ]);
        }
        foreach ($rooms as $room) {
            $room->update(['status' => 'dirty']);
            $this->createTask([
                'type' => 'clean', 'booking_id' => $booking->id, 'room_id' => $room->id, 'facility_id' => $booking->facility_id,
                'title' => "تنظيف {$room->number} بعد خروج {$booking->guest_name}", 'due_date' => today(),
            ]);
        }
        app(GuestService::class)->afterCheckout($booking);
    }

    /** Scheduled: check out overnight stays whose departure time has passed today. */
    public function autoCheckOut(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        if ($now->format('H:i') < config('hotel.checkout_time')) {
            return 0;
        }
        $due = Booking::with('facility')->where('status', BookingStatus::Confirmed)->whereNull('checked_out_at')
            ->whereDate('end_date', '<=', $now->toDateString())
            ->whereColumn('end_date', '>', 'start_date')
            ->get();
        $due->each(fn (Booking $b) => $this->checkOut($b));

        return $due->count();
    }

    public function start(StaffTask $task, User $user): void
    {
        $task->update(['status' => 'in_progress', 'started_at' => now(), 'assigned_to' => $task->assigned_to ?? $user->id]);
        if ($task->type === 'clean' && $task->room) {
            $task->room->update(['status' => 'cleaning']);
        }
    }

    public function complete(StaffTask $task, User $user): void
    {
        $task->update(['status' => 'done', 'done_at' => now(), 'done_by' => $user->id, 'started_at' => $task->started_at ?? now()]);
        if (in_array($task->type, ['clean', 'prepare'], true) && $task->room && $task->room->status !== 'maintenance') {
            $task->room->update(['status' => 'ready']);
        }
    }

    public function createTask(array $data, ?User $by = null): StaffTask
    {
        $task = StaffTask::create($data + ['created_by' => $by?->id]);
        $this->notifyStaff($task);

        return $task;
    }

    /** Optional SMS to housekeeping staff (off by default: each message costs money). */
    private function notifyStaff(StaffTask $task): void
    {
        if (Setting::get('staff_sms') !== '1' || ! $task->due_date->lte(today()->addDay())) {
            return;
        }
        $recipients = $task->assigned_to
            ? User::whereKey($task->assigned_to)->get()
            : User::whereIn('role', ['supervisor', 'housekeeping'])->get();

        foreach ($recipients->whereNotNull('phone') as $user) {
            $this->sms->send($user->phone, 'staff_task', "مهمة جديدة ({$task->due_date->format('m-d')}): {$task->title}");
        }
    }
}
