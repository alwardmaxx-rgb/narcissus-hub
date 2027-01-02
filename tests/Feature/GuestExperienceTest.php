<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Campaign;
use App\Models\Coupon;
use App\Models\Facility;
use App\Models\Guest;
use App\Models\Occasion;
use App\Models\Review;
use App\Models\Room;
use App\Models\ServiceItem;
use App\Models\ServiceRequest;
use App\Models\Setting;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\GuestService;
use App\Services\OccasionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuestExperienceTest extends TestCase
{
    use RefreshDatabase;

    private Facility $rooms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2027-01-10 10:00'));
        $this->rooms = Facility::create(['kind' => 'room', 'name' => 'غرفة مزدوجة', 'units' => 2, 'price' => 30000, 'price_unit' => 'night', 'deposit_percent' => 50, 'max_guests' => 2, 'active' => true]);
        foreach (['101', '102'] as $n) {
            Room::create(['facility_id' => $this->rooms->id, 'number' => $n]);
        }
        Setting::put(['staff_alert_phone' => '967770000000', 'wifi_password' => 'Narc2027', 'google_review_url' => 'https://g.page/r/narcissus/review']);
    }

    private function user(string $role): User
    {
        return User::firstOrCreate(['email' => "{$role}@x.test"], ['name' => $role, 'role' => $role, 'password' => 'secret123']);
    }

    /** Confirmed desk booking arriving today, staying 2 nights. */
    private function stay(string $from = '2027-01-10', string $to = '2027-01-12'): Booking
    {
        $this->actingAs($this->user('reception'));
        $this->post('/admin/bookings/new', [
            'facility_id' => $this->rooms->id, 'start_date' => $from, 'end_date' => $to, 'quantity' => 1, 'guests' => 2,
            'guest_name' => 'سالم', 'guest_phone' => '771234567', 'source' => 'phone', 'payment_mode' => 'arrival',
        ])->assertSessionHasNoErrors();

        return Booking::latest('id')->first();
    }

    private function lastSms(?string $event = null): SmsMessage
    {
        return SmsMessage::when($event, fn ($q) => $q->where('event', $event))->latest('id')->firstOrFail();
    }

    public function test_integrations_page_saves_keys_encrypted_and_masked(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/admin/integrations')->assertOk()->assertSee('eZee');
        $this->post('/admin/integrations', [
            'msg_channel' => 'sms', 'sms_driver' => 'smsto', 'sms_sender' => 'NARCISS', 'smsto_api_key' => 'secret-key-1234',
            'staff_alert_phone' => '771111111', 'ezee_api_url' => 'https://ezee.example/api', 'ezee_hotel_code' => 'H1', 'ezee_enabled' => '1',
        ])->assertSessionHas('ok');

        $raw = Setting::find('smsto_api_key')->value;
        $this->assertNotSame('secret-key-1234', $raw, 'API keys are stored encrypted.');
        $this->assertSame('secret-key-1234', Setting::get('smsto_api_key'));
        $this->assertSame('967771111111', Setting::get('staff_alert_phone'));
        $this->get('/admin/integrations')->assertSee('1234')->assertDontSee('secret-key-1234');

        // Leaving the key empty keeps it.
        $this->post('/admin/integrations', ['msg_channel' => 'whatsapp', 'sms_driver' => 'log', 'wa_phone_id' => '555'])->assertSessionHas('ok');
        $this->assertSame('secret-key-1234', Setting::get('smsto_api_key'));
        $this->assertSame('whatsapp', Setting::get('msg_channel'));

        $this->post('/admin/integrations/test-sms', ['phone' => '771234567', 'channel' => 'sms'])->assertSessionHas('ok');
        $this->assertSame('sent', $this->lastSms('test')->status);

        $this->actingAs($this->user('reception'))->get('/admin/integrations')->assertForbidden();
    }

    public function test_templates_are_editable_and_can_be_switched_off(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/admin/templates')->assertOk()->assertSee('تأكيد الحجز');
        $on = array_fill_keys(array_keys(\App\Services\Sms\Templates::ALL), '1');
        unset($on['arrival']);
        $this->post('/admin/templates', ['tpl' => ['confirmed' => 'تم يا {الاسم}! حجزك {رقم_الحجز} مؤكد.'], 'on' => $on])->assertSessionHas('ok');

        $booking = $this->stay();
        $this->assertSame("تم يا سالم! حجزك {$booking->code} مؤكد.", $this->lastSms('confirmed')->body);
        $this->assertNull(app(\App\Services\Sms\SmsService::class)->arrivalReminder($booking), 'Switched-off templates are not sent.');
    }

    public function test_check_in_sends_welcome_with_room_wifi_and_services_link(): void
    {
        $booking = $this->stay();
        $this->post("/admin/bookings/{$booking->code}/checkin")->assertSessionHas('ok');
        $this->assertNotNull($booking->fresh()->checked_in_at);
        $sms = $this->lastSms('checkin');
        $this->assertStringContainsString('غرفتك رقم '.$booking->rooms->first()->number, $sms->body);
        $this->assertStringContainsString('Narc2027', $sms->body);
        $this->assertStringContainsString($booking->guestUrl(), $sms->body);

        auth()->logout();
        $this->get($booking->guestUrl())->assertOk()->assertSee('اطلب خدمة')->assertSee('Narc2027');
        $this->get("/stay/{$booking->code}/wrongtoken1")->assertNotFound();
    }

    public function test_room_qr_order_reaches_staff_and_goes_on_the_bill_when_delivered(): void
    {
        $booking = $this->stay();
        $juice = ServiceItem::create(['category' => 'food', 'name' => 'عصير', 'price' => 1500]);
        $room = $booking->rooms->first();
        auth()->logout();

        $this->get($room->qrUrl())->assertRedirect($booking->guestUrl());
        $this->post(route('guest.order', [$booking, $booking->guestToken()]), ['type' => 'food', 'qty' => [$juice->id => 2], 'notes' => 'بدون سكر'])
            ->assertSessionHas('ok');
        $request = ServiceRequest::sole();
        $this->assertSame(3000, $request->total);
        $this->assertSame($room->id, $request->room_id);
        $this->assertStringContainsString('غرفة '.$room->number, $this->lastSms('staff_alert')->body);
        $this->assertSame('967770000000', $this->lastSms('staff_alert')->to);

        $this->actingAs($this->user('housekeeping'));
        $this->get('/staff/requests')->assertOk()->assertSee('عصير');
        $this->getJson('/staff/feed')->assertJson(['requests' => 1, 'latest_request_id' => $request->id]);
        $this->post("/staff/requests/{$request->id}", ['status' => 'in_progress'])->assertSessionHas('ok');
        $this->getJson(route('guest.status', [$booking, $booking->guestToken()]))->assertJson([['label' => 'قيد التنفيذ']]);
        $this->post("/staff/requests/{$request->id}", ['status' => 'delivered'])->assertSessionHas('ok');
        $this->post("/staff/requests/{$request->id}", ['status' => 'delivered'])->assertStatus(422);

        $booking->refresh();
        $this->assertSame(1, $booking->charges()->count());
        $this->assertSame(60000 + 3000, $booking->billTotal());
        $this->assertSame(63000, $booking->remaining());
        $this->getJson(route('guest.status', [$booking, $booking->guestToken()]))->assertJson([['label' => 'تم التوصيل']]);
    }

    public function test_extend_stay_needs_reception_and_a_free_room(): void
    {
        $booking = $this->stay();
        auth()->logout();
        $this->post(route('guest.extend', [$booking, $booking->guestToken()]), ['kind' => 'extend', 'nights' => 1])->assertSessionHas('ok');
        $request = ServiceRequest::sole();
        $this->assertSame(30000, $request->total);

        $this->actingAs($this->user('housekeeping'))->post("/staff/requests/{$request->id}", ['status' => 'delivered'])->assertForbidden();
        $this->actingAs($this->user('reception'))->post("/staff/requests/{$request->id}", ['status' => 'delivered'])->assertSessionHas('ok');
        $booking->refresh();
        $this->assertSame('2027-01-13', $booking->end_date->toDateString());
        $this->assertSame(90000, $booking->billTotal());
        $this->assertStringContainsString('تم تمديد إقامتك حتى 2027-01-13', $this->lastSms('service_extend')->body);

        // Another guest has the same room from the 13th: the next extension is refused.
        $other = $this->stay('2027-01-13', '2027-01-15');
        $other->rooms()->sync($booking->rooms->pluck('id'));
        Booking::whereKey($other->id)->update(['facility_id' => $this->rooms->id]);
        $this->post(route('guest.extend', [$booking, $booking->guestToken()]), ['kind' => 'extend', 'nights' => 1]);
        $second = ServiceRequest::latest('id')->first();
        $this->post("/staff/requests/{$second->id}", ['status' => 'delivered'])->assertSessionHasErrors('status');
        $this->assertSame('2027-01-13', $booking->fresh()->end_date->toDateString());

        // Late checkout adds the fee.
        $this->post("/staff/requests/{$second->id}", ['status' => 'rejected', 'staff_note' => 'الغرفة محجوزة'])->assertSessionHas('ok');
        $this->post(route('guest.extend', [$booking, $booking->guestToken()]), ['kind' => 'late', 'until' => '16:00'])->assertSessionHas('ok');
        $late = ServiceRequest::latest('id')->first();
        $this->post("/staff/requests/{$late->id}", ['status' => 'delivered'])->assertSessionHas('ok');
        $this->assertSame(100000, $booking->fresh()->billTotal());
    }

    public function test_pre_check_in_keeps_the_id_photo_private_and_deletes_it_after_the_stay(): void
    {
        Storage::fake('local');
        $booking = $this->stay('2027-01-11', '2027-01-12');
        $this->get($booking->guestUrl('precheckin'))->assertOk();
        $this->post(route('guest.precheckin.save', [$booking, $booking->guestToken()]), [
            'id_type' => 'national', 'id_number' => '01010101', 'arrival_time' => '3 عصراً',
            'id_photo' => UploadedFile::fake()->image('id.jpg'),
        ])->assertSessionHas('ok');
        $booking->refresh();
        $this->assertNotNull($booking->precheckin_at);
        Storage::disk('local')->assertExists($booking->id_file);
        $this->assertStringStartsWith('ids/', $booking->id_file);

        $this->get("/admin/bookings/{$booking->code}/id")->assertOk();
        $this->actingAs($this->user('accountant'))->get("/admin/bookings/{$booking->code}/id")->assertForbidden();

        $this->travelTo(CarbonImmutable::parse('2027-01-12 13:00'));
        app(\App\Services\HousekeepingService::class)->checkOut($booking);
        $this->assertSame(0, app(GuestService::class)->purgeIdFiles(), 'Kept for a while after check-out.');
        $this->travel(31)->days();
        $this->assertSame(1, app(GuestService::class)->purgeIdFiles());
        Storage::disk('local')->assertMissing($booking->id_file);
        $this->assertNull($booking->fresh()->id_file);
    }

    public function test_checkout_awards_points_sends_thanks_and_review_goes_google_or_management(): void
    {
        $booking = $this->stay();
        $this->post("/admin/bookings/{$booking->code}/checkout")->assertSessionHas('ok');

        $guest = Guest::sole();
        $this->assertSame(20, $guest->points, '10 points a night × 2 nights');
        $this->assertSame(1, $guest->stays);
        $sms = $this->lastSms('after_stay');
        $coupon = Coupon::where('reason', 'الزيارة القادمة')->sole();
        $this->assertSame(10, $coupon->percent);
        $this->assertStringContainsString($coupon->code, $sms->body);
        $this->assertStringContainsString($booking->guestUrl('review'), $sms->body);

        // Running it twice (auto check-out) does not give points twice.
        app(GuestService::class)->afterCheckout($booking->fresh());
        $this->assertSame(20, $guest->fresh()->points);

        auth()->logout();
        $this->post(route('guest.review.save', [$booking, $booking->guestToken()]), ['rating' => 5, 'comment' => 'ممتاز']);
        $this->get($booking->guestUrl('review'))->assertSee('اكتب تقييمك على Google');
        $alerts = SmsMessage::where('event', 'staff_alert')->count();

        $low = $this->stay();
        $this->post("/admin/bookings/{$low->code}/checkout");
        auth()->logout();
        $this->post(route('guest.review.save', [$low, $low->guestToken()]), ['rating' => 2, 'comment' => 'المكيف لا يعمل']);
        $this->get($low->guestUrl('review'))->assertDontSee('Google')->assertSee('إدارة الفندق');
        $this->assertSame($alerts + 1, SmsMessage::where('event', 'staff_alert')->count());
        $this->assertStringContainsString('2/5', $this->lastSms('staff_alert')->body);

        $this->actingAs($this->user('reception'))->get('/admin/reviews')->assertOk()->assertSee('المكيف لا يعمل');
        $this->assertSame(0, Review::whereNull('seen_at')->count());
    }

    public function test_points_redeem_for_free_night_that_prices_one_night_at_zero(): void
    {
        $guest = Guest::create(['phone' => '967777123456', 'name' => 'أحمد', 'points' => 250]);
        $this->actingAs($this->user('reception'));
        $this->get("/admin/guests/{$guest->id}")->assertOk()->assertSee('ليلة مجانية');
        $this->post("/admin/guests/{$guest->id}/redeem", ['reward' => 'free_night'])->assertSessionHas('ok');
        $this->assertSame(50, $guest->fresh()->points);
        $coupon = Coupon::where('kind', 'free_night')->sole();
        $this->assertStringContainsString($coupon->code, $this->lastSms('points_redeemed')->body);
        $this->post("/admin/guests/{$guest->id}/redeem", ['reward' => 'free_night'])->assertSessionHasErrors('reward');

        $this->getJson("/api/quote?facility_id={$this->rooms->id}&start_date=2027-01-20&end_date=2027-01-23&coupon_code={$coupon->code}&guest_phone=777123456")
            ->assertJson(['subtotal' => 90000, 'discount' => 30000, 'total' => 60000, 'coupon' => ['valid' => true, 'label' => 'ليلة مجانية']]);
    }

    public function test_birthday_from_booking_page_gets_greeting_with_code(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-04-04 11:00'));
        \App\Models\Wallet::create(['code' => 'jaib', 'name' => 'جيب', 'merchant_number' => '123456', 'adapter' => 'manual', 'active' => true]);
        $this->postJson('/api/bookings', [
            'facility_id' => $this->rooms->id, 'start_date' => '2027-04-20', 'end_date' => '2027-04-21',
            'guest_name' => 'منى', 'guest_phone' => '777999888', 'birthday' => '1995-04-05',
        ])->assertCreated();
        $this->assertSame('birthday', Occasion::sole()->type);

        $this->assertSame(['before' => 1, 'day' => 0], app(OccasionService::class)->sendDue());
        $sms = $this->lastSms('birthday_before');
        $this->assertStringContainsString('غداً عيد ميلادك', $sms->body);
        $this->assertStringContainsString(Coupon::sole()->code, $sms->body);
    }

    public function test_winback_and_marketing_campaign(): void
    {
        Guest::create(['phone' => '967771000001', 'name' => 'قديم', 'last_stay_on' => '2026-09-01']);
        Guest::create(['phone' => '967771000002', 'name' => 'حديث', 'last_stay_on' => '2026-12-20']);
        Guest::create(['phone' => '967771000003', 'name' => 'رافض', 'last_stay_on' => '2026-01-01', 'marketing_opt_out' => true]);

        $this->assertSame(1, app(GuestService::class)->sendWinback());
        $this->assertSame(0, app(GuestService::class)->sendWinback(), 'Once per absence.');
        $this->assertStringContainsString('اشتقنا لك يا قديم', $this->lastSms('winback')->body);
        $this->assertSame(15, Coupon::sole()->percent);

        $this->actingAs($this->user('admin'));
        $this->get('/admin/campaigns')->assertOk()->assertSee('عرض نهاية الأسبوع');
        $this->post('/admin/campaigns', ['title' => 'عرض', 'body' => 'مرحبا {الاسم}'])->assertSessionHasErrors('confirm');
        $this->post('/admin/campaigns', ['title' => 'عرض', 'body' => 'مرحبا {الاسم}', 'confirm' => '1'])->assertSessionHas('ok');
        $this->assertSame(2, app(GuestService::class)->sendCampaigns(1) + app(GuestService::class)->sendCampaigns(1));
        app(GuestService::class)->sendCampaigns(1);
        $this->assertSame('done', Campaign::sole()->status);
        $this->assertSame(2, SmsMessage::where('event', 'marketing')->count());
        $this->assertSame('مرحبا حديث', $this->lastSms('marketing')->body);
    }

    public function test_admin_pages_render(): void
    {
        $booking = $this->stay();
        ServiceItem::create(['category' => 'food', 'name' => 'شاي', 'price' => 500]);
        $this->actingAs($this->user('admin'));
        foreach (['/admin/services', '/admin/rooms/qr', '/admin/guests', '/admin/website', "/admin/bookings/{$booking->code}"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/rooms/qr')->assertSee('data:image/svg+xml;base64', false);
        $this->post('/admin/services', ['category' => 'food', 'name' => 'قهوة', 'price' => 700])->assertSessionHas('ok');
        $this->assertSame(2, ServiceItem::count());
    }

    public function test_guest_profile_opens_with_points_history(): void
    {
        $guest = Guest::create(['phone' => '967771234567', 'name' => 'سالم', 'points' => 0]);
        app(GuestService::class)->addPoints($guest, 120, 'رصيد افتتاحي');
        $this->actingAs($this->user('reception'));
        $this->get("/admin/guests/{$guest->id}")->assertOk()->assertSee('رصيد افتتاحي');
    }
}
