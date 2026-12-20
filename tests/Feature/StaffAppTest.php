<?php

namespace Tests\Feature;

use App\Models\AppToken;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\MenuOrder;
use App\Models\Payment;
use App\Models\Room;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Android staff app «طاقم نارسس»: role pages in the mobile design, sign-in key and notifications feed. */
class StaffAppTest extends TestCase
{
    use RefreshDatabase;

    private const APP = ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) NarcissusStaff/1.0'];

    private function user(string $role): User
    {
        return User::create(['name' => "موظف {$role}", 'email' => "{$role}@x.test", 'role' => $role, 'password' => 'secret123']);
    }

    private function booking(): Booking
    {
        $facility = Facility::create(['kind' => 'room', 'name' => 'جناح', 'units' => 2, 'price' => 30000, 'price_unit' => 'night', 'deposit_percent' => 50, 'max_guests' => 2, 'active' => true]);

        return Booking::create([
            'code' => 'NR-100', 'source' => 'website', 'facility_id' => $facility->id, 'guest_name' => 'محمد صالح', 'guest_phone' => '771234567',
            'start_date' => today(), 'end_date' => today()->addDays(2), 'quantity' => 1, 'guests' => 2, 'total' => 60000, 'amount_due_now' => 30000,
            'amount_paid' => 0, 'status' => 'under_review',
        ]);
    }

    private function payment(Booking $booking): Payment
    {
        $wallet = Wallet::create(['code' => 'jaib', 'name' => 'جيب', 'merchant_number' => '123456', 'active' => true]);

        return Payment::create(['booking_id' => $booking->id, 'wallet_id' => $wallet->id, 'transaction_ref' => '17981885597568', 'payer_phone' => '771234567', 'amount' => 30000, 'status' => 'submitted']);
    }

    private function order(): MenuOrder
    {
        $order = MenuOrder::create(['code' => 'A-118', 'guest_name' => 'علي', 'location_type' => 'room', 'location' => '302', 'total' => 7500, 'status' => 'new']);
        $order->items()->create(['name' => 'مندي دجاج', 'quantity' => 2, 'price' => 3000, 'line_total' => 6000]);

        return $order;
    }

    private function roomRequest(string $type = 'housekeeping'): ServiceRequest
    {
        $facility = Facility::firstOrCreate(['name' => 'غرف'], ['kind' => 'room', 'units' => 1, 'price' => 1, 'price_unit' => 'night', 'deposit_percent' => 0, 'max_guests' => 2, 'active' => true]);
        $room = Room::firstOrCreate(['facility_id' => $facility->id, 'number' => '714']);

        return ServiceRequest::create(['room_id' => $room->id, 'type' => $type, 'items' => [['name' => 'مناشف حمام', 'qty' => 2]], 'status' => 'new']);
    }

    private function feed(string $token)
    {
        return $this->withHeaders(['Authorization' => "Bearer {$token}"])->getJson('/api/staff-app/feed');
    }

    public function test_website_is_unchanged_but_the_app_gets_the_mobile_design(): void
    {
        $this->actingAs($this->user('accountant'));
        $this->payment($this->booking());

        $this->get('/admin/payments')->assertOk()->assertSee('لوحة الإدارة')->assertDontSee('طاقم نارسس');
        $this->withHeaders(self::APP)->get('/admin/payments')->assertOk()
            ->assertSee('طاقم نارسس')->assertSee('17981885597568')->assertSee('✓ تأكيد')->assertDontSee('لوحة الإدارة');
    }

    public function test_login_in_the_app_opens_each_role_on_its_own_section(): void
    {
        $this->withHeaders(self::APP)->get('/admin/login')->assertOk()->assertSee('ابقَ مسجلاً على هذا الجوال');

        $expect = ['accountant' => '/admin/payments', 'restaurant' => '/admin/orders', 'room_service' => '/staff/requests', 'reception' => '/admin/bookings', 'housekeeping' => '/staff', 'manager' => '/admin/bookings'];
        foreach ($expect as $role => $path) {
            $this->user($role);
            $this->withHeaders(self::APP)->post('/admin/login', ['email' => "{$role}@x.test", 'password' => 'secret123'])->assertRedirect($path);
            $this->post('/admin/logout');
        }
    }

    public function test_room_service_sees_room_requests_only(): void
    {
        $this->actingAs($this->user('room_service'));
        $request = $this->roomRequest();
        $late = $this->roomRequest('late_checkout');

        $this->withHeaders(self::APP)->get('/staff/requests')->assertOk()->assertSee('مناشف حمام')->assertDontSee('تأخير المغادرة')->assertDontSee('/staff/rooms');
        $this->post("/staff/requests/{$request->id}", ['status' => 'delivered'])->assertSessionHas('ok');
        $this->post("/staff/requests/{$late->id}", ['status' => 'delivered'])->assertForbidden();

        foreach (['/staff', '/staff/rooms', '/admin/payments', '/admin/orders', '/admin/bookings'] as $path) {
            $this->get($path)->assertForbidden();
        }
        // The website sends them to the same place.
        $this->get('/admin')->assertRedirect('/staff/requests');
    }

    public function test_every_app_page_renders_for_its_role(): void
    {
        $booking = $this->booking();
        $this->payment($booking);
        $this->order();
        $this->roomRequest();

        $pages = [
            'accountant' => ['/admin/payments', '/admin/payments?show=verified', '/admin/bookings', "/admin/bookings/{$booking->code}", '/app/account'],
            'restaurant' => ['/admin/orders', '/admin/orders?show=today', '/admin/menu', '/app/account'],
            'room_service' => ['/staff/requests', '/staff/requests?show=done', '/app/account'],
            'housekeeping' => ['/staff', '/staff/rooms', '/staff/requests'],
            'reception' => ['/admin/bookings?arrive=today', '/admin/bookings?leave=today', '/admin/bookings?ezee=missing', "/admin/bookings/{$booking->code}", '/staff/requests', '/admin/orders'],
            'admin' => ['/admin/payments', '/admin/orders', '/staff', '/staff/rooms', '/admin/menu', '/app/account'],
        ];
        foreach ($pages as $role => $paths) {
            $this->actingAs($this->user($role));
            foreach ($paths as $path) {
                $r = $this->withHeaders(self::APP)->get($path);
                $this->assertSame(200, $r->status(), "{$role} {$path}");
                $r->assertSee("طاقم نارسس", false);
            }
        }
        $this->actingAs(User::where('role', 'accountant')->first());
        $this->withHeaders(self::APP)->get('/app')->assertRedirect(route('admin.payments'));
    }

    public function test_the_phone_gets_a_key_and_the_feed_holds_only_its_roles_work(): void
    {
        $this->payment($this->booking());
        $this->order();
        $this->roomRequest();

        $accountant = $this->user('accountant');
        $token = $this->actingAs($accountant)->postJson('/app/token', ['device' => 'Samsung A15'])->assertOk()->json('token');
        $this->assertSame(1, AppToken::count());
        $this->assertNotSame($token, AppToken::first()->token_hash, 'Only a hash of the key is stored.');

        $this->app['auth']->forgetGuards();
        $items = $this->feed($token)->assertOk()->assertJsonPath('name', $accountant->name)->json('items');
        $this->assertSame(['payment'], array_values(array_unique(array_column($items, 'type'))));
        $this->assertStringContainsString('30,000', $items[0]['body']);

        $restaurant = $this->user('restaurant');
        $chef = AppToken::issue($restaurant, null);
        $this->assertSame(['order:'.MenuOrder::first()->id], array_column($this->feed($chef)->json('items'), 'key'));

        $rs = AppToken::issue($this->user('room_service'), null);
        $this->assertSame(['request'], array_values(array_unique(array_column($this->feed($rs)->json('items'), 'type'))));

        // Once handled, it leaves the feed.
        MenuOrder::first()->update(['status' => 'preparing']);
        $this->assertSame([], $this->feed($chef)->json('items'));
    }

    public function test_bad_or_revoked_keys_are_refused(): void
    {
        $this->getJson('/api/staff-app/feed')->assertUnauthorized();
        $this->feed('nonsense')->assertUnauthorized();

        $token = AppToken::issue($this->user('restaurant'), 'phone');
        $this->feed($token)->assertOk();
        $this->withHeaders(['Authorization' => "Bearer {$token}"])->postJson('/api/staff-app/logout')->assertOk();
        $this->feed($token)->assertUnauthorized();

        // A role with no app section (e.g. after the manager changes it) stops getting anything.
        $user = $this->user('housekeeping');
        $key = AppToken::issue($user, null);
        $user->update(['role' => 'nobody']);
        $this->feed($key)->assertUnauthorized();
    }

    public function test_wrong_passwords_lock_only_that_email_with_a_clear_message(): void
    {
        $this->user('restaurant');
        $this->user('accountant');
        for ($i = 0; $i < 5; $i++) {
            $this->withHeaders(self::APP)->post('/admin/login', ['email' => 'restaurant@x.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->withHeaders(self::APP)->post('/admin/login', ['email' => 'restaurant@x.test', 'password' => 'secret123'])
            ->assertRedirect()->assertSessionHasErrors(['email' => 'محاولات دخول كثيرة. انتظر دقيقة ثم حاول مرة أخرى، وتأكد من البريد وكلمة المرور.']);
        $this->assertGuest();

        // A colleague on the same network still signs in.
        $this->withHeaders(self::APP)->post('/admin/login', ['email' => 'accountant@x.test', 'password' => 'secret123'])->assertRedirect('/admin/payments');
        $this->assertAuthenticated();
    }
}
