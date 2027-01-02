<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Setting;
use App\Models\SmsMessage;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private Facility $rooms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2027, 1, 10)->setTime(10, 0));
        $this->rooms = Facility::create(['kind' => 'room', 'name' => 'غرفة مزدوجة', 'units' => 2, 'price' => 30000, 'price_unit' => 'night', 'deposit_percent' => 50, 'max_guests' => 2, 'active' => true]);
        Wallet::create(['code' => 'jaib', 'name' => 'جيب', 'merchant_number' => '123456', 'adapter' => 'manual', 'active' => true]);
    }

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'email' => "{$role}@x.test", 'role' => $role, 'password' => 'secret123']);
    }

    private function newBooking(array $overrides = [])
    {
        return $this->post('/admin/bookings/new', $overrides + [
            'facility_id' => $this->rooms->id, 'start_date' => '2027-01-10', 'end_date' => '2027-01-12', 'quantity' => 1, 'guests' => 2,
            'guest_name' => 'سالم', 'guest_phone' => '771234567', 'source' => 'walkin', 'payment_mode' => 'cash', 'cash_amount' => 60000,
        ]);
    }

    public function test_dashboard_and_calendar_load_for_every_role(): void
    {
        foreach (['admin', 'accountant', 'reception', 'manager'] as $role) {
            $this->actingAs($this->user($role));
            $this->get('/admin')->assertOk()->assertSee('وصول اليوم');
            $this->get('/admin/calendar')->assertOk()->assertSee('غرفة مزدوجة');
        }
    }

    public function test_reception_takes_walkin_booking_paid_in_cash(): void
    {
        $this->actingAs($reception = $this->user('reception'));
        $this->newBooking()->assertRedirect();

        $b = Booking::sole();
        $this->assertSame(BookingStatus::Confirmed, $b->status);
        $this->assertSame('walkin', $b->source);
        $this->assertSame($reception->id, $b->created_by);
        $this->assertSame(60000, $b->amount_paid);
        $this->assertNull($b->payments()->sole()->wallet_id);
        $this->assertSame('confirmed', SmsMessage::sole()->event);

        $this->get('/admin')->assertSee('سالم');
        $this->get("/admin/bookings/{$b->code}")->assertOk()->assertSee('نقداً في الاستقبال');
    }

    public function test_phone_booking_on_hold_sends_wallet_sms_and_cash_is_recorded_later(): void
    {
        $this->actingAs($this->user('reception'));
        $this->newBooking(['payment_mode' => 'hold', 'cash_amount' => null, 'source' => 'phone'])->assertRedirect();
        $b = Booking::sole();
        $this->assertSame(BookingStatus::PendingPayment, $b->status);
        $this->assertSame('payment_request', SmsMessage::sole()->event);

        $this->post("/admin/bookings/{$b->code}/cash", ['amount' => 30000])->assertRedirect();
        $this->assertSame(BookingStatus::AwaitingConfirmation, $b->fresh()->status);
        $this->post("/admin/bookings/{$b->code}/confirm")->assertSessionHas('ok');
        $this->assertSame(BookingStatus::Confirmed, $b->fresh()->status);
        $this->post("/admin/bookings/{$b->code}/cash", ['amount' => 90000])->assertSessionHasErrors('amount');
    }

    public function test_pay_on_arrival_confirms_and_respects_availability(): void
    {
        $this->actingAs($this->user('reception'));
        $this->newBooking(['payment_mode' => 'arrival', 'quantity' => 2])->assertRedirect();
        $this->assertSame(BookingStatus::Confirmed, Booking::sole()->status);
        $this->newBooking(['payment_mode' => 'arrival'])->assertSessionHasErrors('start_date');
    }

    public function test_accountant_cannot_create_bookings_or_edit_website(): void
    {
        $this->actingAs($this->user('accountant'));
        $this->get('/admin/bookings/new')->assertForbidden();
        $this->get('/admin/website')->assertForbidden();
    }

    public function test_admin_manages_website_settings(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/admin/website')->assertOk()->assertSee('/rooms/');
        $this->post('/admin/website', [
            'online_booking' => '0', 'announcement_enabled' => '1', 'announcement_text' => 'خصم الشتاء',
            'announcement_link' => '/offers/', 'booking_notice' => 'ملاحظة', 'contact_phone' => '778880838', 'whatsapp' => '967778880838',
        ])->assertRedirect()->assertSessionHas('ok');

        $this->getJson('/api/site')->assertJson(['online_booking' => false, 'announcement' => ['text' => 'خصم الشتاء', 'link' => '/offers/']]);
        $this->postJson('/api/bookings', ['facility_id' => $this->rooms->id, 'start_date' => '2027-01-12', 'end_date' => '2027-01-13', 'guest_name' => 'x', 'guest_phone' => '777123456'])
            ->assertStatus(422);

        Setting::put(['online_booking' => '1']);
        $this->getJson('/api/facilities')->assertJson(['online_booking' => true, 'booking_notice' => 'ملاحظة']);
    }

    public function test_collected_chart_is_only_for_those_who_review_payments(): void
    {
        $this->actingAs($this->user('reception'));
        $this->newBooking()->assertRedirect();
        $this->get('/admin')->assertOk()->assertDontSee('المحصّل خلال 14 يوماً');
        $this->actingAs($this->user('accountant'));
        $this->get('/admin')->assertOk()->assertSee('المحصّل خلال 14 يوماً')->assertSee('60,000 ريال');
    }

    public function test_menu_shows_only_what_the_role_may_open(): void
    {
        $this->actingAs($this->user('restaurant'));
        $this->get('/admin/orders')->assertOk()->assertSee(route('admin.menu'))->assertDontSee(route('admin.payments'))->assertDontSee(route('admin.users'));
    }
}
