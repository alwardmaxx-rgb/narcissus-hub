<?php

namespace Tests\Feature;

use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Sms\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebsiteAndSmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_the_hotel_website(): void
    {
        $this->get('/')->assertOk()->assertSee('نارسس', false)->assertSee('action="/booking"', false);
    }

    public function test_booking_page_uses_site_design_and_old_url_redirects(): void
    {
        $this->get('/booking')->assertOk()->assertSee('/assets/css/site.css', false)->assertSee('id="facility"', false);
        $this->get('/book')->assertRedirect('/booking');
    }

    public function test_unknown_page_shows_site_404(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('/assets/css/site.css', false);
    }

    public function test_smsto_driver_sends_with_bearer_key_and_sender(): void
    {
        config(['sms.driver' => 'smsto', 'sms.smsto.api_key' => 'test-key', 'sms.smsto.sender' => 'NARCISS']);
        Http::fake(['api.sms.to/*' => Http::response(['success' => true, 'message_id' => 'abc'])]);

        $message = app(SmsService::class)->send('777123456', 'test', 'مرحبا');

        $this->assertSame('sent', $message->status);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.sms.to/sms/send'
            && $r->hasHeader('Authorization', 'Bearer test-key')
            && $r['to'] === '+967777123456' && $r['sender_id'] === 'NARCISS' && $r['message'] === 'مرحبا');
    }

    public function test_smsto_failure_is_logged_as_failed(): void
    {
        config(['sms.driver' => 'smsto', 'sms.smsto.api_key' => 'bad']);
        Http::fake(['api.sms.to/*' => Http::response(['success' => false, 'message' => 'Unauthenticated'], 401)]);

        $this->assertSame('failed', app(SmsService::class)->send('777123456', 'test', 'x')->status);
    }

    public function test_admin_can_send_test_sms(): void
    {
        $admin = User::create(['name' => 'a', 'email' => 'a@x.test', 'role' => 'admin', 'password' => 'secret123']);

        $this->actingAs($admin)->post('/admin/sms/test', ['phone' => '777123456'])->assertRedirect()->assertSessionHas('ok');
        $this->assertSame('test', SmsMessage::sole()->event);

        $reception = User::create(['name' => 'r', 'email' => 'r@x.test', 'role' => 'reception', 'password' => 'secret123']);
        $this->actingAs($reception)->post('/admin/sms/test', ['phone' => '777123456'])->assertForbidden();
    }
}
