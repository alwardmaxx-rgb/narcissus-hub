<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuOrder;
use App\Models\SmsMessage;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuOrderTest extends TestCase
{
    use RefreshDatabase;

    private MenuItem $pizza;

    private MenuItem $fries;

    protected function setUp(): void
    {
        parent::setUp();
        $food = MenuCategory::create(['name' => 'البيتزا', 'name_en' => 'Pizza']);
        $this->pizza = $food->items()->create(['name' => 'بيتزا دجاج كبير', 'price' => 4000, 'available' => true]);
        $this->fries = $food->items()->create(['name' => 'نفر شيبس', 'price' => 500, 'available' => true]);
    }

    private function order(array $overrides = [])
    {
        return $this->postJson('/api/menu/orders', $overrides + [
            'guest_name' => 'سالم', 'guest_phone' => '777123456', 'location_type' => 'room', 'location' => '204',
            'items' => [['id' => $this->pizza->id, 'quantity' => 2], ['id' => $this->fries->id, 'quantity' => 1]],
        ]);
    }

    public function test_links_and_menu_pages_open_for_guests(): void
    {
        $this->get('/links')->assertOk()->assertSee('/menu', false)->assertSee('narcissussanaa');
        $this->get('/menu?room=204')->assertOk()->assertSee('بيتزا دجاج كبير');
    }

    public function test_guest_order_is_priced_from_the_server_and_alerts_staff(): void
    {
        config(['hotel.order_notify_phones' => ['733600888']]);

        $res = $this->order(['items' => [['id' => $this->pizza->id, 'quantity' => 2], ['id' => $this->fries->id, 'quantity' => 1], ['id' => $this->fries->id, 'quantity' => 1]]])
            ->assertCreated()->assertJson(['status' => 'new', 'total' => 9000, 'where' => 'غرفة 204']);

        $order = MenuOrder::where('code', $res['code'])->sole();
        $this->assertSame(2, $order->items()->count());
        $sms = SmsMessage::sole();
        $this->assertSame('967733600888', $sms->to);
        $this->assertStringContainsString($order->code, $sms->body);
        $this->assertStringContainsString('غرفة 204', $sms->body);
    }

    public function test_items_that_are_off_or_unpriced_cannot_be_ordered(): void
    {
        $this->fries->update(['available' => false]);
        $this->order()->assertStatus(422)->assertJsonValidationErrors('items');

        $this->fries->update(['available' => true, 'price' => null]);
        $this->order()->assertStatus(422)->assertJsonValidationErrors('items');
        $this->assertSame(0, MenuOrder::count());
    }

    public function test_room_or_table_number_is_required_unless_pickup(): void
    {
        $this->order(['location' => ''])->assertStatus(422)->assertJsonValidationErrors('location');
        $this->order(['location_type' => 'pickup', 'location' => ''])->assertCreated()->assertJson(['where' => 'استلام من المطعم']);
    }

    public function test_staff_move_order_along_and_guest_sees_status(): void
    {
        $code = $this->order()->json('code');
        $order = MenuOrder::where('code', $code)->sole();
        $staff = User::factory()->create(['role' => 'restaurant']);

        $this->actingAs($staff)->get('/admin/orders')->assertOk()->assertSee($code);
        $this->actingAs($staff)->post("/admin/orders/{$code}", ['status' => 'preparing'])->assertRedirect();
        $this->getJson("/api/menu/orders/{$code}")->assertOk()->assertJson(['status' => 'preparing', 'status_label' => 'قيد التحضير']);

        // Cannot jump back to new.
        $this->actingAs($staff)->post("/admin/orders/{$code}", ['status' => 'new'])->assertSessionHasErrors('status');
        $this->actingAs($staff)->post("/admin/orders/{$code}", ['status' => 'delivered']);

        $order->refresh();
        $this->assertSame('delivered', $order->status);
        $this->assertSame($staff->id, $order->handled_by);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_restaurant_staff_cannot_reach_payments_and_accountant_cannot_reach_orders(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'restaurant']))->get('/admin/payments')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'restaurant']))->get('/admin')->assertRedirect('/admin/orders');
        $this->actingAs(User::factory()->create(['role' => 'accountant']))->get('/admin/orders')->assertForbidden();
    }

    public function test_staff_can_mark_item_sold_out_and_change_price(): void
    {
        $staff = User::factory()->create(['role' => 'restaurant']);
        $this->actingAs($staff)->get('/admin/menu')->assertOk();
        $this->actingAs($staff)->post("/admin/menu/items/{$this->fries->id}/toggle");
        $this->assertFalse($this->fries->fresh()->available);

        $this->actingAs($staff)->post("/admin/menu/items/{$this->pizza->id}", [
            'menu_category_id' => $this->pizza->menu_category_id, 'name' => 'بيتزا دجاج كبير', 'price' => 4200, 'available' => 1,
        ])->assertRedirect();
        $this->assertSame(4200, $this->pizza->fresh()->price);
    }

    public function test_menu_seeder_loads_printed_menu_once(): void
    {
        MenuCategory::query()->delete();
        $this->seed(MenuSeeder::class);
        $this->assertSame(6, MenuCategory::count());
        $this->assertSame(65, MenuItem::count());
        $this->assertNull(MenuItem::where('name_en', 'Tortilla')->sole()->price);
        $this->get('/menu')->assertSee('تورتيلا');
        $this->seed(MenuSeeder::class);
        $this->assertSame(65, MenuItem::count());
        foreach (MenuItem::pluck('image') as $image) {
            $this->assertFileExists(public_path('images/menu/'.$image));
        }
    }
}
