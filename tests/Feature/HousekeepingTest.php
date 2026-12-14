<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Room;
use App\Models\StaffTask;
use App\Models\User;
use App\Services\HousekeepingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HousekeepingTest extends TestCase
{
    use RefreshDatabase;

    private Facility $rooms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2027, 1, 10)->setTime(10, 0));
        $this->rooms = Facility::create(['kind' => 'room', 'name' => 'غرفة مزدوجة', 'units' => 2, 'price' => 30000, 'price_unit' => 'night', 'deposit_percent' => 50, 'max_guests' => 2, 'active' => true]);
        foreach (['101', '102'] as $n) {
            Room::create(['facility_id' => $this->rooms->id, 'number' => $n]);
        }
    }

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'email' => "{$role}@x.test", 'role' => $role, 'password' => 'secret123']);
    }

    private function deskBooking(string $from = '2027-01-11', string $to = '2027-01-13'): Booking
    {
        $this->post('/admin/bookings/new', [
            'facility_id' => $this->rooms->id, 'start_date' => $from, 'end_date' => $to, 'quantity' => 1, 'guests' => 2,
            'guest_name' => 'سالم', 'guest_phone' => '771234567', 'source' => 'phone', 'payment_mode' => 'arrival',
        ])->assertSessionHasNoErrors();

        return Booking::latest('id')->first();
    }

    public function test_confirmed_booking_holds_a_room_and_creates_prepare_task(): void
    {
        $this->actingAs($this->user('reception'));
        $a = $this->deskBooking();
        $b = $this->deskBooking();

        $this->assertCount(1, $a->rooms);
        $this->assertCount(1, $b->rooms);
        $this->assertNotEquals($a->rooms->first()->id, $b->rooms->first()->id, 'Two guests must never share a room.');

        $task = StaffTask::where('booking_id', $a->id)->sole();
        $this->assertSame('prepare', $task->type);
        $this->assertSame('2027-01-11', $task->due_date->toDateString());
        $this->assertStringContainsString($a->rooms->first()->number, $task->title);
    }

    public function test_worker_sees_task_in_staff_app_and_finishing_marks_room_ready(): void
    {
        $this->actingAs($this->user('reception'));
        $booking = $this->deskBooking('2027-01-10', '2027-01-11');
        $room = $booking->rooms->first();
        $room->update(['status' => 'dirty']);
        $task = StaffTask::sole();

        $worker = $this->user('housekeeping');
        $this->actingAs($worker)->get('/staff')->assertOk()->assertSee($task->title);
        $this->getJson('/staff/feed')->assertJson(['open' => 1, 'latest_id' => $task->id]);
        $this->get('/admin')->assertRedirect('/staff');
        $this->get('/admin/bookings')->assertForbidden();

        $this->post("/staff/tasks/{$task->id}/done")->assertRedirect();
        $this->assertSame('done', $task->fresh()->status);
        $this->assertSame('ready', $room->fresh()->status);
    }

    public function test_checkout_makes_room_dirty_and_creates_clean_task(): void
    {
        $this->actingAs($this->user('reception'));
        $booking = $this->deskBooking('2027-01-10', '2027-01-11');
        $this->travelTo(now()->setDate(2027, 1, 11)->setTime(12, 30));

        $this->assertSame(1, app(HousekeepingService::class)->autoCheckOut());
        $room = $booking->rooms->first()->fresh();
        $this->assertSame('dirty', $room->status);
        $clean = StaffTask::where('type', 'clean')->sole();
        $this->assertSame($room->id, $clean->room_id);
        $this->assertSame('cancelled', StaffTask::where('type', 'prepare')->sole()->status);
        $this->assertSame(0, app(HousekeepingService::class)->autoCheckOut(), 'Runs every 15 minutes, must not duplicate.');
    }

    public function test_cancel_releases_room_and_supervisor_assigns_tasks(): void
    {
        $this->actingAs($this->user('reception'));
        $booking = $this->deskBooking();
        $this->post("/admin/bookings/{$booking->code}/cancel", ['reason' => 'طلب الضيف']);
        $this->assertCount(0, $booking->fresh()->rooms);
        $this->assertSame('cancelled', StaffTask::sole()->status);

        $supervisor = $this->user('supervisor');
        $worker = $this->user('housekeeping');
        $this->actingAs($supervisor)->post('/staff/tasks', ['title' => 'تغيير الستائر', 'assigned_to' => $worker->id])->assertRedirect();
        $task = StaffTask::where('type', 'other')->sole();
        $this->assertSame($worker->id, $task->assigned_to);

        $other = User::create(['name' => 'w2', 'email' => 'w2@x.test', 'role' => 'housekeeping', 'password' => 'secret123']);
        $this->actingAs($other)->get('/staff')->assertDontSee('تغيير الستائر');
        $this->post("/staff/tasks/{$task->id}/done")->assertForbidden();
    }

    public function test_reception_can_move_guest_to_another_free_room_only(): void
    {
        $this->actingAs($this->user('reception'));
        $a = $this->deskBooking();
        $b = $this->deskBooking();
        $roomOfB = $b->rooms->first();

        $this->post("/admin/bookings/{$a->code}/rooms", ['rooms' => [$roomOfB->id]])->assertSessionHasErrors();

        $this->post("/admin/bookings/{$b->code}/cancel", ['reason' => 'x']);
        $this->post("/admin/bookings/{$a->code}/rooms", ['rooms' => [$roomOfB->id]])->assertSessionHasNoErrors();
        $this->assertSame($roomOfB->id, $a->fresh()->rooms->sole()->id);
        $this->assertSame($roomOfB->id, StaffTask::where('booking_id', $a->id)->active()->sole()->room_id);
    }

    public function test_admin_adds_rooms_in_bulk(): void
    {
        $this->actingAs($this->user('admin'));
        $this->post('/admin/rooms', ['facility_id' => $this->rooms->id, 'numbers' => '201-203, C1'])->assertSessionHas('ok');
        $this->assertSame(6, Room::count());
        $this->get('/admin/rooms')->assertOk()->assertSee('C1');
    }
}
