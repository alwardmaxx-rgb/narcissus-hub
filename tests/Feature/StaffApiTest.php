<?php

namespace Tests\Feature;

use App\Models\AppToken;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuOrder;
use App\Models\Payment;
use App\Models\Room;
use App\Models\ServiceRequest;
use App\Models\StaffTask;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** JSON API of the Flutter staff app (apps/staff_app). */
class StaffApiTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/staff-app/v1';

    private function user(string $role): User
    {
        return User::firstOrCreate(['email' => "{$role}@x.test"], ['name' => "موظف {$role}", 'role' => $role, 'password' => 'secret123']);
    }

    private function as(string $role): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders(['Authorization' => 'Bearer '.AppToken::issue($this->user($role), 'test')]);
    }

    private function facility(): Facility
    {
        return Facility::firstOrCreate(['name' => 'جناح'], ['kind' => 'room', 'units' => 2, 'price' => 30000, 'price_unit' => 'night', 'deposit_percent' => 50, 'max_guests' => 2, 'active' => true]);
    }

    private function room(string $number = '101'): Room
    {
        return Room::firstOrCreate(['facility_id' => $this->facility()->id, 'number' => $number])->refresh();
    }

    private function booking(string $status = 'confirmed', string $code = 'NR-1'): Booking
    {
        return Booking::create([
            'code' => $code, 'source' => 'website', 'facility_id' => $this->facility()->id, 'guest_name' => 'محمد صالح', 'guest_phone' => '771234567',
            'start_date' => today(), 'end_date' => today()->addDays(2), 'quantity' => 1, 'guests' => 2, 'total' => 60000, 'amount_due_now' => 30000,
            'amount_paid' => 0, 'status' => $status,
        ]);
    }

    private function payment(Booking $booking, string $ref = '17981885597568'): Payment
    {
        $wallet = Wallet::firstOrCreate(['code' => 'jaib'], ['name' => 'جيب', 'merchant_number' => '123456', 'active' => true]);

        return Payment::create(['booking_id' => $booking->id, 'wallet_id' => $wallet->id, 'transaction_ref' => $ref, 'payer_phone' => '771234567', 'amount' => 30000, 'status' => 'submitted']);
    }

    public function test_login_gives_a_token_and_the_sections_of_the_role(): void
    {
        $expected = [
            'accountant' => ['payments', 'bookings'],
            'reception' => ['bookings', 'orders', 'requests', 'rooms'],
            'restaurant' => ['orders', 'menu'],
            'room_service' => ['requests'],
            'housekeeping' => ['tasks', 'requests', 'rooms'],
        ];
        foreach ($expected as $role => $sections) {
            $this->user($role);
            // Capitals in the address do not matter.
            $response = $this->postJson(self::API.'/login', ['email' => ucfirst($role).'@X.test', 'password' => 'secret123', 'device' => 'Samsung A15'])->assertOk();
            $this->assertSame($sections, $response->json('user.sections'), $role);
            $this->withHeaders(['Authorization' => 'Bearer '.$response->json('token')])->getJson(self::API.'/home')->assertOk()->assertJsonPath('user.role', $role);
        }
    }

    public function test_wrong_password_is_refused_and_repeated_attempts_are_locked(): void
    {
        $this->user('restaurant');
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::API.'/login', ['email' => 'restaurant@x.test', 'password' => 'wrong'])->assertUnprocessable()->assertJsonPath('errors.email.0', 'البريد أو كلمة المرور غير صحيحة.');
        }
        $this->postJson(self::API.'/login', ['email' => 'restaurant@x.test', 'password' => 'secret123'])->assertTooManyRequests();
        $this->assertSame(0, AppToken::count());
    }

    public function test_every_route_needs_a_token_and_the_right_role(): void
    {
        $booking = $this->booking();
        foreach (['/home', '/bookings', '/payments', '/orders', '/menu', '/requests', '/tasks', '/rooms'] as $path) {
            $this->getJson(self::API.$path)->assertUnauthorized();
        }

        $forbidden = [
            'accountant' => ['/orders', '/menu', '/requests', '/tasks', '/rooms', '/bookings/options'],
            'restaurant' => ['/bookings', "/bookings/{$booking->code}", '/payments', '/requests', '/tasks', '/rooms'],
            'room_service' => ['/bookings', '/payments', '/orders', '/menu', '/tasks', '/rooms'],
            'housekeeping' => ['/bookings', '/payments', '/orders', '/menu'],
            'reception' => ['/payments', '/menu'],
        ];
        foreach ($forbidden as $role => $paths) {
            $this->as($role);
            foreach ($paths as $path) {
                $this->assertSame(403, $this->getJson(self::API.$path)->status(), "{$role} {$path}");
            }
        }
        // The accountant reads bookings but cannot change them.
        $this->as('accountant')->getJson(self::API."/bookings/{$booking->code}")->assertOk();
        $this->postJson(self::API."/bookings/{$booking->code}/cancel", ['reason' => 'x'])->assertForbidden();
        $this->assertSame('confirmed', $booking->fresh()->status->value);
    }

    public function test_changing_the_password_signs_out_every_phone(): void
    {
        $this->as('reception')->getJson(self::API.'/home')->assertOk();
        $this->user('reception')->update(['password' => 'another-secret']);
        $this->app['auth']->forgetGuards();
        $this->getJson(self::API.'/home')->assertUnauthorized();
    }

    public function test_accountant_approves_and_rejects_payments(): void
    {
        $first = $this->payment($booking = $this->booking('under_review'));
        $second = $this->payment($other = $this->booking('under_review', 'NR-2'), '222');

        $this->as('accountant')->getJson(self::API.'/payments')->assertOk()->assertJsonCount(2, 'payments')
            ->assertJsonPath('payments.0.ref', '17981885597568')->assertJsonPath('payments.0.due', 30000);
        $this->postJson(self::API."/payments/{$first->id}/approve", ['actual_amount' => 30000])->assertOk();
        $this->assertSame('awaiting_confirmation', $booking->fresh()->status->value);
        // A second tap on the same payment changes nothing.
        $this->postJson(self::API."/payments/{$first->id}/approve")->assertUnprocessable();
        $this->assertSame(30000, $booking->fresh()->amount_paid);

        $this->postJson(self::API."/payments/{$second->id}/reject")->assertUnprocessable();
        $this->postJson(self::API."/payments/{$second->id}/reject", ['reason' => 'غير موجودة في الكشف'])->assertOk();
        $this->assertSame('pending_payment', $other->fresh()->status->value);
        $this->getJson(self::API.'/payments?show=rejected')->assertJsonPath('payments.0.reject_reason', 'غير موجودة في الكشف');
    }

    public function test_reception_is_alerted_and_confirms_a_paid_booking(): void
    {
        $booking = $this->booking('awaiting_confirmation');
        $home = $this->as('reception')->getJson(self::API.'/home')->assertOk();
        $this->assertStringContainsString('بانتظار تأكيدك', $home->json('items.0.title'));
        $this->getJson(self::API."/bookings/{$booking->code}")->assertJsonPath('booking.can_confirm', true)->assertJsonPath('booking.live', true);
        $this->postJson(self::API."/bookings/{$booking->code}/confirm")->assertOk()
            ->assertJsonPath('booking.status', 'confirmed')->assertJsonPath('booking.can_confirm', false);
        $this->postJson(self::API."/bookings/{$booking->code}/confirm")->assertUnprocessable();
        $this->as('accountant')->postJson(self::API."/bookings/{$booking->code}/confirm")->assertForbidden();
    }

    public function test_reception_runs_a_stay_from_booking_to_checkout(): void
    {
        $room = $this->room('101');
        $this->room('102');
        $code = $this->as('reception')->postJson(self::API.'/bookings', [
            'facility_id' => $this->facility()->id, 'start_date' => today()->toDateString(), 'end_date' => today()->addDays(2)->toDateString(),
            'quantity' => 1, 'guests' => 2, 'guest_name' => 'سالم أحمد', 'guest_phone' => '771 234 567', 'source' => 'phone', 'payment_mode' => 'arrival',
        ])->assertCreated()->assertJsonPath('booking.status', 'confirmed')->assertJsonPath('booking.rooms.0.number', '101')->json('booking.code');

        $url = self::API."/bookings/{$code}";
        $this->getJson(self::API.'/bookings?tab=arrive')->assertJsonPath('bookings.0.code', $code);
        $this->postJson("{$url}/rooms", ['rooms' => [Room::where('number', '102')->value('id')]])->assertOk()->assertJsonPath('booking.rooms.0.number', '102');
        $this->postJson("{$url}/ezee", ['ezee_reservation_no' => 'EZ-9'])->assertJsonPath('booking.ezee', 'EZ-9');
        $this->postJson("{$url}/cash", ['amount' => 70000])->assertUnprocessable();
        $this->postJson("{$url}/cash", ['amount' => 60000])->assertJsonPath('booking.remaining', 0);
        $this->postJson("{$url}/charge", ['description' => 'غسيل', 'amount' => 1500])->assertJsonPath('booking.remaining', 1500);
        $this->assertNotNull($this->postJson("{$url}/checkin")->assertOk()->json('booking.checked_in_at'));
        $this->postJson("{$url}/checkout")->assertOk()->assertJsonPath('booking.live', false);

        $this->assertSame('dirty', Room::where('number', '102')->value('status'));
        $this->assertSame('ready', $room->fresh()->status);
        $this->postJson("{$url}/cancel", ['reason' => 'متأخر'])->assertUnprocessable();
    }

    public function test_a_room_held_by_another_guest_cannot_be_assigned(): void
    {
        $room = $this->room();
        $this->booking()->rooms()->attach($room);
        $other = $this->booking('confirmed', 'NR-2');

        $this->as('reception')->postJson(self::API."/bookings/{$other->code}/rooms", ['rooms' => [$room->id]])
            ->assertUnprocessable()->assertJsonPath('message', 'هذه الغرفة محجوزة لضيف آخر في نفس الفترة.');
        $this->assertSame(0, $other->rooms()->count());
    }

    public function test_restaurant_moves_orders_and_updates_the_menu(): void
    {
        $order = MenuOrder::create(['code' => 'OR118', 'guest_name' => 'علي', 'location_type' => 'room', 'location' => '302', 'total' => 6000, 'status' => 'new']);
        $order->items()->create(['name' => 'مندي دجاج', 'quantity' => 2, 'price' => 3000, 'line_total' => 6000]);
        $item = MenuItem::create(['menu_category_id' => MenuCategory::create(['name' => 'سندوتشات', 'sort' => 1, 'active' => true])->id, 'name' => 'تورتيلا', 'price' => null, 'sort' => 1, 'available' => true]);

        $this->as('restaurant')->getJson(self::API.'/orders')->assertJsonPath('orders.0.items.0.quantity', 2)->assertJsonPath('orders.0.next', ['preparing', 'cancelled']);
        $this->postJson(self::API.'/orders/OR118', ['status' => 'delivered'])->assertUnprocessable();
        $this->postJson(self::API.'/orders/OR118', ['status' => 'cancelled'])->assertUnprocessable();
        $this->postJson(self::API.'/orders/OR118', ['status' => 'preparing'])->assertOk()->assertJsonPath('order.status', 'preparing');
        $this->postJson(self::API.'/orders/OR118', ['status' => 'delivered'])->assertOk();
        $this->getJson(self::API.'/orders?show=today')->assertJsonPath('today_total', 6000);

        $this->postJson(self::API."/menu/{$item->id}", ['price' => 2500])->assertOk()->assertJsonPath('item.price', 2500)->assertJsonPath('item.available', true);
        $this->postJson(self::API."/menu/{$item->id}", ['available' => false])->assertJsonPath('item.price', 2500)->assertJsonPath('item.available', false);
    }

    public function test_room_service_never_sees_or_decides_stay_extensions(): void
    {
        $towels = ServiceRequest::create(['room_id' => $this->room()->id, 'type' => 'housekeeping', 'items' => [['name' => 'مناشف', 'qty' => 2]], 'status' => 'new']);
        $late = ServiceRequest::create(['room_id' => $this->room()->id, 'type' => 'late_checkout', 'status' => 'new']);

        $this->as('room_service')->getJson(self::API.'/requests')->assertJsonCount(1, 'requests')->assertJsonPath('requests.0.items.0.quantity', 2);
        $this->postJson(self::API."/requests/{$late->id}", ['status' => 'delivered'])->assertForbidden();
        $this->postJson(self::API."/requests/{$towels->id}", ['status' => 'delivered'])->assertOk();
        $this->as('reception')->getJson(self::API.'/requests')->assertJsonCount(1, 'requests')->assertJsonPath('requests.0.desk_only', true);
    }

    public function test_housekeeping_tasks_and_rooms(): void
    {
        $room = $this->room();
        $room->update(['status' => 'dirty']);
        $worker = $this->user('housekeeping');
        $colleague = User::create(['name' => 'زميل', 'email' => 'c@x.test', 'role' => 'housekeeping', 'password' => 'secret123']);
        $mine = StaffTask::create(['type' => 'clean', 'room_id' => $room->id, 'title' => 'تنظيف 101', 'due_date' => today(), 'status' => 'open']);
        $theirs = StaffTask::create(['type' => 'other', 'title' => 'مهمة زميل', 'due_date' => today(), 'status' => 'open', 'assigned_to' => $colleague->id]);

        $this->as('housekeeping')->getJson(self::API.'/tasks')->assertJsonCount(1, 'tasks')->assertJsonPath('tasks.0.room', '101')->assertJsonPath('workers', []);
        $this->postJson(self::API."/tasks/{$theirs->id}/done")->assertForbidden();
        $this->postJson(self::API.'/tasks', ['title' => 'x'])->assertForbidden();
        $this->postJson(self::API."/tasks/{$mine->id}/start")->assertOk();
        $this->assertSame('cleaning', $room->fresh()->status);
        $this->postJson(self::API."/tasks/{$mine->id}/done")->assertOk();
        $this->getJson(self::API.'/rooms')->assertJsonPath('facilities.0.rooms.0.status', 'ready');
        $this->postJson(self::API."/rooms/{$room->id}/status", ['status' => 'maintenance'])->assertOk();

        $this->as('supervisor')->postJson(self::API.'/tasks', ['title' => 'تغيير الشراشف', 'room_id' => $room->id, 'assigned_to' => $worker->id])->assertCreated();
        $this->assertSame($worker->id, StaffTask::latest('id')->value('assigned_to'));
    }

    public function test_home_shows_only_the_numbers_of_the_role(): void
    {
        $this->payment($this->booking('under_review'));

        $this->assertSame([], $this->as('restaurant')->getJson(self::API.'/home')->json('occupancy'));
        $keys = array_column($this->getJson(self::API.'/home')->json('stats'), 'key');
        $this->assertSame(['orders_open', 'orders_total'], $keys);

        $home = $this->as('admin')->getJson(self::API.'/home')->assertOk();
        $this->assertSame(1, $home->json('counts.payment'));
        $this->assertContains('revenue_today', array_column($home->json('stats'), 'key'));
        $this->assertSame(['name' => 'جناح', 'used' => 1, 'units' => 2], $home->json('occupancy.0'));
    }
}
