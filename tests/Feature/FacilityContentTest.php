<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilityContentTest extends TestCase
{
    use RefreshDatabase;

    private array $form = ['kind' => 'room', 'name' => 'جناح ملكي', 'units' => 2, 'price' => 75000, 'price_unit' => 'night', 'deposit_percent' => 100, 'active' => 1];

    private function as(string $role): static
    {
        return $this->actingAs(User::create(['name' => $role, 'email' => "{$role}@x.test", 'role' => $role, 'password' => 'secret123']));
    }

    public function test_what_the_admin_writes_reaches_the_website_booking_and_guest_pages(): void
    {
        $this->as('admin')->post('/admin/facilities', $this->form + ['content' => [
            'components' => "- سرير كبير\r\n\r\n• صالة <b>جلوس</b>", 'services' => '', 'instructions' => 'يلزم إحضار الهوية',
        ]])->assertSessionHasNoErrors();
        $suite = Facility::sole();

        $this->getJson('/api/facilities')->assertOk()->assertJsonPath('facilities.0.content', [
            'components' => ['سرير كبير', 'صالة <b>جلوس</b>'], 'services' => [], 'instructions' => ['يلزم إحضار الهوية'],
        ]);
        $this->get('/admin/facilities')->assertOk()->assertSee("سرير كبير\nصالة <b>جلوس</b>");

        $code = $this->postJson('/api/bookings', ['facility_id' => $suite->id, 'start_date' => today()->toDateString(), 'end_date' => today()->addDay()->toDateString(), 'guest_name' => 'سالم', 'guest_phone' => '771234567'])
            ->assertCreated()->assertJsonPath('instructions', ['يلزم إحضار الهوية'])->json('code');
        $booking = Booking::where('code', $code)->sole();
        $booking->update(['status' => 'confirmed', 'confirmed_at' => now()]);
        $this->get($booking->guestUrl())->assertOk()->assertSee('يلزم إحضار الهوية')->assertSee('صالة <b>جلوس</b>')->assertDontSee('<h2>الخدمات</h2>', false);
    }

    public function test_each_facility_keeps_its_own_content_and_sections_can_be_changed_or_cleared(): void
    {
        $this->as('admin');
        $a = Facility::create($this->form);
        $b = Facility::create(['name' => 'غرفة فردية'] + $this->form);
        $a->saveContent(['components' => 'سرير', 'services' => 'إنترنت']);
        $b->saveContent(['components' => 'مكتب']);

        $this->post("/admin/facilities/{$a->id}", $this->form + ['content' => ['services' => '']])->assertSessionHasNoErrors();
        $this->assertSame(['components' => ['سرير'], 'services' => [], 'instructions' => []], $a->content());
        $this->post("/admin/facilities/{$a->id}", $this->form)->assertSessionHasNoErrors(); // a form without the new fields
        $this->assertSame(['سرير'], $a->content()['components']);
        $this->assertSame(['مكتب'], $b->content()['components']);
    }

    public function test_only_settings_managers_can_write_it(): void
    {
        $f = Facility::create($this->form);
        $this->as('reception')->post("/admin/facilities/{$f->id}", $this->form + ['content' => ['components' => 'x']])->assertForbidden();
        $this->assertSame([], $f->content()['components']);
    }
}
