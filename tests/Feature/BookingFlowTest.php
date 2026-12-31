<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\SmsMessage;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private Facility $rooms;

    private Wallet $jaib;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2027, 1, 10)->setTime(10, 0));
        $this->rooms = Facility::create(['kind' => 'room', 'name' => 'غرفة مزدوجة', 'units' => 2, 'price' => 30000, 'price_unit' => 'night', 'deposit_percent' => 50, 'max_guests' => 2, 'active' => true]);
        $this->jaib = Wallet::create(['code' => 'jaib', 'name' => 'جيب', 'merchant_number' => '123456', 'adapter' => 'manual', 'active' => true]);
    }

    private function book(array $overrides = []): TestResponse
    {
        return $this->postJson('/api/bookings', $overrides + [
            'facility_id' => $this->rooms->id, 'start_date' => '2027-01-12', 'end_date' => '2027-01-14',
            'quantity' => 1, 'guests' => 2, 'guest_name' => 'أحمد', 'guest_phone' => '777123456',
        ]);
    }

    public function test_guest_gets_quote_and_hold_with_payment_sms(): void
    {
        $this->getJson("/api/quote?facility_id={$this->rooms->id}&start_date=2027-01-12&end_date=2027-01-14")
            ->assertOk()->assertJson(['available' => true, 'total' => 60000, 'due_now' => 30000]);

        $res = $this->book()->assertCreated()->assertJson(['status' => 'pending_payment', 'total' => 60000, 'amount_due_now' => 30000]);

        $sms = SmsMessage::sole();
        $this->assertSame('967777123456', $sms->to);
        $this->assertSame('payment_request', $sms->event);
        $this->assertStringContainsString('123456', $sms->body);
        $this->assertStringContainsString($res['code'], $sms->body);
    }

    public function test_units_cannot_be_overbooked_but_back_to_back_stays_are_fine(): void
    {
        $this->book()->assertCreated();
        $this->book()->assertCreated();
        $this->book()->assertStatus(422)->assertJsonValidationErrors('start_date');
        // Checking in on the day the others check out is allowed.
        $this->book(['start_date' => '2027-01-14', 'end_date' => '2027-01-15'])->assertCreated();
    }

    public function test_automatic_mode_confirms_when_the_accountant_approves(): void
    {
        Setting::put(['booking_confirmation' => 'auto']);
        $code = $this->book()->json('code');
        $this->postJson("/api/bookings/{$code}/payments", ['wallet_id' => $this->jaib->id, 'transaction_ref' => 'TX1', 'amount' => 30000])
            ->assertOk()->assertJson(['status' => 'under_review', 'payment_status' => 'submitted']);

        $accountant = User::factory()->create(['role' => 'accountant']);
        $payment = Payment::sole();
        $this->actingAs($accountant)->post("/admin/payments/{$payment->id}/approve", ['actual_amount' => 30000])->assertRedirect();

        $booking = Booking::sole();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(30000, $booking->amount_paid);
        $this->assertSame(30000, $booking->remaining());
        $this->assertTrue(SmsMessage::where('event', 'confirmed')->exists());
    }

    public function test_by_default_staff_confirm_the_booking_after_the_payment(): void
    {
        $code = $this->book()->json('code');
        $this->postJson("/api/bookings/{$code}/payments", ['wallet_id' => $this->jaib->id, 'transaction_ref' => 'TX1', 'amount' => 30000])->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'accountant']));
        $this->post('/admin/payments/'.Payment::sole()->id.'/approve', ['actual_amount' => 30000])->assertRedirect();

        $booking = Booking::sole();
        $this->assertSame(BookingStatus::AwaitingConfirmation, $booking->status);
        $this->assertSame(30000, $booking->amount_paid);
        $this->assertFalse(SmsMessage::where('event', 'confirmed')->exists());
        $this->getJson("/api/bookings/{$code}")->assertJson(['status' => 'awaiting_confirmation']);

        // A paid booking keeps its unit for as long as staff need.
        $this->travel(2)->days();
        $this->artisan('bookings:expire-holds')->assertSuccessful();
        $this->assertSame(BookingStatus::AwaitingConfirmation, $booking->fresh()->status);

        $this->post("/admin/bookings/{$code}/confirm")->assertForbidden(); // the accountant only reviews payments
        $this->actingAs(User::factory()->create(['role' => 'reception']));
        $this->get('/admin/bookings')->assertOk()->assertSee('بانتظار التأكيد')->assertSee("/admin/bookings/{$code}/confirm");
        $this->get("/admin/bookings/{$code}")->assertOk()->assertSee("/admin/bookings/{$code}/confirm");
        $this->post("/admin/bookings/{$code}/confirm")->assertSessionHas('ok');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->confirmed_at);

        // Pressing twice sends nothing twice.
        $this->post("/admin/bookings/{$code}/confirm")->assertSessionHasErrors('booking');
        $this->assertSame(1, SmsMessage::where('event', 'confirmed')->count());
        $this->get("/admin/bookings/{$code}")->assertDontSee("/admin/bookings/{$code}/confirm");
    }

    public function test_staff_confirm_an_unpaid_booking_and_later_payments_keep_it_confirmed(): void
    {
        $code = $this->book()->json('code');
        $this->actingAs(User::factory()->create(['role' => 'reception']));
        $this->post("/admin/bookings/{$code}/confirm")->assertSessionHas('ok');
        $this->post("/admin/bookings/{$code}/cash", ['amount' => 10000])->assertRedirect();

        $booking = Booking::sole();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(10000, $booking->amount_paid);
    }

    public function test_cancelled_or_expired_bookings_cannot_be_confirmed(): void
    {
        $code = $this->book()->json('code');
        $this->postJson("/api/bookings/{$code}/payments", ['wallet_id' => $this->jaib->id, 'transaction_ref' => 'TX1', 'amount' => 30000]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post("/admin/bookings/{$code}/cancel", ['reason' => 'بطلب الضيف']);
        $this->post("/admin/bookings/{$code}/confirm")->assertSessionHasErrors('booking');
        // Approving the transfer afterwards records the money without bringing the booking back.
        $this->post('/admin/payments/'.Payment::sole()->id.'/approve');
        $this->assertSame(BookingStatus::Cancelled, Booking::sole()->status);
        Booking::sole()->update(['status' => 'expired']);
        $this->post("/admin/bookings/{$code}/confirm")->assertSessionHasErrors('booking');
    }

    public function test_admin_chooses_who_confirms_from_the_integrations_page(): void
    {
        $this->assertFalse(Setting::autoConfirm());
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/integrations')->assertOk()->assertSee('طريقة تأكيد الحجز');
        $this->post('/admin/integrations', ['msg_channel' => 'sms', 'booking_confirmation' => 'auto'])->assertSessionHas('ok');
        $this->assertTrue(Setting::autoConfirm());
        $this->post('/admin/integrations', ['msg_channel' => 'sms', 'booking_confirmation' => 'other'])->assertSessionHasErrors('booking_confirmation');
    }

    public function test_same_transaction_number_cannot_be_used_twice(): void
    {
        $a = $this->book()->json('code');
        $b = $this->book()->json('code');
        $this->postJson("/api/bookings/{$a}/payments", ['wallet_id' => $this->jaib->id, 'transaction_ref' => 'TX9', 'amount' => 30000])->assertOk();
        $this->postJson("/api/bookings/{$b}/payments", ['wallet_id' => $this->jaib->id, 'transaction_ref' => 'TX9', 'amount' => 30000])
            ->assertStatus(422)->assertJsonValidationErrors('transaction_ref');
    }

    public function test_rejected_payment_reopens_payment_window(): void
    {
        $code = $this->book()->json('code');
        $this->postJson("/api/bookings/{$code}/payments", ['wallet_id' => $this->jaib->id, 'transaction_ref' => 'BAD', 'amount' => 30000]);
        $this->actingAs(User::factory()->create(['role' => 'accountant']))
            ->post('/admin/payments/'.Payment::sole()->id.'/reject', ['reason' => 'لا توجد عملية بهذا الرقم']);

        $this->assertSame(BookingStatus::PendingPayment, Booking::sole()->status);
        $this->assertTrue(SmsMessage::where('event', 'payment_rejected')->exists());
    }

    public function test_partial_payment_keeps_booking_unconfirmed(): void
    {
        $code = $this->book()->json('code');
        $this->postJson("/api/bookings/{$code}/payments", ['wallet_id' => $this->jaib->id, 'transaction_ref' => 'P1', 'amount' => 30000]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post('/admin/payments/'.Payment::sole()->id.'/approve', ['actual_amount' => 10000]);

        $booking = Booking::sole();
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertSame(10000, $booking->amount_paid);
    }

    public function test_unpaid_holds_expire_and_free_the_unit(): void
    {
        $this->book();
        $this->book();
        $this->travel(31)->minutes();
        $this->artisan('bookings:expire-holds')->assertSuccessful();

        $this->assertSame(2, Booking::where('status', 'expired')->count());
        $this->assertSame(2, SmsMessage::where('event', 'expired')->count());
        $this->book()->assertCreated();
    }

    public function test_payment_after_expiry_is_refused(): void
    {
        $code = $this->book()->json('code');
        $this->travel(31)->minutes();
        $this->postJson("/api/bookings/{$code}/payments", ['wallet_id' => $this->jaib->id, 'transaction_ref' => 'LATE', 'amount' => 30000])
            ->assertStatus(422);
    }

    public function test_reminders_are_sent_once(): void
    {
        $booking = Booking::create(['code' => 'NRTEST01', 'facility_id' => $this->rooms->id, 'guest_name' => 'سارة', 'guest_phone' => '733000000',
            'start_date' => '2027-01-11', 'end_date' => '2027-01-13', 'total' => 60000, 'amount_due_now' => 30000, 'amount_paid' => 60000, 'status' => 'confirmed']);

        $this->artisan('sms:reminders')->assertSuccessful();
        $this->artisan('sms:reminders')->assertSuccessful();
        $this->assertSame(1, SmsMessage::where('event', 'arrival_reminder')->count());

        $this->travelTo(now()->setDate(2027, 1, 13)->setTime(8, 30));
        $this->artisan('sms:reminders')->assertSuccessful();
        $this->artisan('sms:reminders')->assertSuccessful();
        $this->assertSame(1, SmsMessage::where('event', 'checkout_reminder')->count());
        $this->assertNotNull($booking->fresh()->checkout_reminder_sent_at);
    }

    public function test_roles_limit_admin_pages(): void
    {
        $reception = User::factory()->create(['role' => 'reception']);
        $this->actingAs($reception)->get('/admin/bookings')->assertOk();
        $this->actingAs($reception)->get('/admin/payments')->assertForbidden();
        $this->actingAs($reception)->get('/admin/facilities')->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        foreach (['bookings', 'payments', 'facilities', 'wallets', 'users', 'sms'] as $page) {
            $this->actingAs($admin)->get("/admin/{$page}")->assertOk();
        }
        $this->get('/')->assertOk();
    }

    public function test_reception_links_ezee_reservation(): void
    {
        $code = $this->book()->json('code');
        $this->actingAs(User::factory()->create(['role' => 'reception']))
            ->post("/admin/bookings/{$code}/ezee", ['ezee_reservation_no' => 'RES-5501'])->assertRedirect();
        $this->assertSame('RES-5501', Booking::sole()->ezee_reservation_no);
        $this->actingAs(User::factory()->create(['role' => 'reception']))->get("/admin/bookings/{$code}")->assertOk()->assertSee('RES-5501');
    }

    public function test_day_facility_pricing_per_person(): void
    {
        $pool = Facility::create(['kind' => 'pool', 'name' => 'المسبح', 'units' => 5, 'price' => 2000, 'price_unit' => 'person', 'deposit_percent' => 100, 'active' => true]);
        $this->postJson('/api/bookings', ['facility_id' => $pool->id, 'start_date' => '2027-01-12', 'guests' => 4, 'guest_name' => 'علي', 'guest_phone' => '+967 771 234 567'])
            ->assertCreated()->assertJson(['total' => 8000, 'amount_due_now' => 8000, 'end_date' => '2027-01-12']);
    }
}
