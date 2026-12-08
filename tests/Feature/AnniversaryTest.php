<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Facility;
use App\Models\Occasion;
use App\Models\Setting;
use App\Models\SmsMessage;
use App\Models\User;
use App\Models\Wallet;
use App\Services\BookingService;
use App\Services\OccasionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnniversaryTest extends TestCase
{
    use RefreshDatabase;

    private Facility $rooms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2027-03-09 11:00'));
        $this->rooms = Facility::create(['kind' => 'room', 'name' => 'جناح العرسان', 'units' => 3, 'price' => 40000, 'price_unit' => 'night', 'deposit_percent' => 50, 'max_guests' => 2, 'active' => true]);
        Wallet::create(['code' => 'jaib', 'name' => 'جيب', 'merchant_number' => '123456', 'adapter' => 'manual', 'active' => true]);
    }

    private function book(array $extra = [])
    {
        return $this->postJson('/api/bookings', $extra + [
            'facility_id' => $this->rooms->id, 'start_date' => '2027-03-20', 'end_date' => '2027-03-22',
            'guest_name' => 'أحمد', 'guest_phone' => '777123456',
        ]);
    }

    public function test_groom_saves_wedding_date_when_booking(): void
    {
        $this->getJson('/api/facilities')->assertJson(['occasions' => ['percent' => 20]]);
        $this->book(['wedding_date' => '2025-03-10'])->assertCreated();

        $o = Occasion::sole();
        $this->assertSame('967777123456', $o->phone);
        $this->assertSame('2027-03-10', $o->nextDate()->toDateString());
        $this->assertSame(2, $o->years());
    }

    public function test_reminder_day_before_and_greeting_on_the_day_with_one_code(): void
    {
        Occasion::create(['guest_name' => 'أحمد', 'phone' => '967777123456', 'date' => '2025-03-10']);
        $svc = app(OccasionService::class);

        $this->travelTo(CarbonImmutable::parse('2027-03-09 08:00'));
        $this->assertSame(['before' => 0, 'day' => 0], $svc->sendDue(), 'Not before the morning send time.');

        $this->travelTo(CarbonImmutable::parse('2027-03-09 10:15'));
        $this->assertSame(['before' => 1, 'day' => 0], $svc->sendDue());
        $this->assertSame(['before' => 0, 'day' => 0], $svc->sendDue(), 'Runs every 15 minutes: one message only.');
        $coupon = Coupon::sole();
        $this->assertSame(20, $coupon->percent);
        $this->assertSame('967777123456', $coupon->phone);
        $sms = SmsMessage::sole();
        $this->assertSame('anniversary_before', $sms->event);
        $this->assertStringContainsString('غداً ذكرى زواجكم الـ2', $sms->body);
        $this->assertStringContainsString($coupon->code, $sms->body);

        $this->travelTo(CarbonImmutable::parse('2027-03-10 10:00'));
        $this->assertSame(['before' => 0, 'day' => 1], $svc->sendDue());
        $this->assertSame(1, Coupon::count(), 'Same gift code on the day.');
        $this->assertStringContainsString('كل عام وأنتما بخير', SmsMessage::latest('id')->first()->body);

        // Next year: new reminder and a new code.
        $this->travelTo(CarbonImmutable::parse('2028-03-09 10:00'));
        $this->assertSame(['before' => 1, 'day' => 0], $svc->sendDue());
        $this->assertSame(2, Coupon::count());
    }

    public function test_code_gives_discount_only_to_its_owner_once_and_returns_if_booking_expires(): void
    {
        $coupon = Coupon::create(['code' => 'NRGIFT22', 'phone' => '967777123456', 'percent' => 20, 'expires_on' => '2027-05-01']);

        $this->getJson("/api/quote?facility_id={$this->rooms->id}&start_date=2027-03-20&end_date=2027-03-22&coupon_code=nrgift22&guest_phone=777123456")
            ->assertJson(['subtotal' => 80000, 'discount' => 16000, 'total' => 64000, 'due_now' => 32000, 'coupon' => ['valid' => true]]);
        $this->getJson("/api/quote?facility_id={$this->rooms->id}&start_date=2027-03-20&end_date=2027-03-22&coupon_code=NRGIFT22&guest_phone=771111111")
            ->assertJson(['discount' => 0, 'coupon' => ['valid' => false]]);

        $this->book(['coupon_code' => 'NRGIFT22', 'guest_phone' => '771111111'])->assertStatus(422)->assertJsonValidationErrors('coupon_code');
        $this->book(['coupon_code' => 'NRGIFT22'])->assertCreated()->assertJson(['total' => 64000, 'discount' => 16000]);
        $this->assertNotNull($coupon->fresh()->used_at);
        $this->book(['coupon_code' => 'NRGIFT22'])->assertStatus(422);

        // Unpaid booking expires: the guest gets the code back.
        $this->travel(31)->minutes();
        app(BookingService::class)->expireHolds();
        $this->assertNull($coupon->fresh()->used_at);
    }

    public function test_admin_manages_occasions_and_settings(): void
    {
        $this->actingAs(User::create(['name' => 'a', 'email' => 'a@x.test', 'role' => 'admin', 'password' => 'secret123']));
        $this->post('/admin/occasions', ['type' => 'wedding', 'guest_name' => 'سارة', 'phone' => '771234567', 'date' => '2020-06-01'])->assertSessionHas('ok');
        $this->get('/admin/occasions')->assertOk()->assertSee('سارة')->assertSee('2027-06-01');

        $this->post('/admin/website', [
            'online_booking' => '1', 'occasions_enabled' => '0', 'anniversary_percent' => 30, 'coupon_days' => 30,
            'contact_phone' => '778880838', 'whatsapp' => '967778880838',
        ])->assertSessionHas('ok');
        $this->assertSame('30', Setting::get('anniversary_percent'));
        $this->getJson('/api/facilities')->assertJson(['occasions' => null]);
    }
}
