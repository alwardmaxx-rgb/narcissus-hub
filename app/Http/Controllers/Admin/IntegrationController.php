<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Sms\GatewayFactory;
use App\Services\Sms\SmsService;
use App\Services\Sms\Templates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/** «الربط»: messaging provider (SMS / WhatsApp) and the hotel system (eZee), plus the guest message templates. */
class IntegrationController extends Controller
{
    private const FIELDS = [
        'booking_confirmation' => 'sometimes|required|in:manual,auto',
        'msg_channel' => 'required|in:sms,whatsapp',
        'sms_driver' => 'nullable|in:log,smsto,http',
        'sms_sender' => 'nullable|string|max:11|regex:/^[A-Za-z0-9 ]*$/',
        'smsto_api_key' => 'nullable|string|max:500',
        'sms_url' => 'nullable|url|max:300',
        'sms_method' => 'nullable|in:GET,POST',
        'sms_username' => 'nullable|string|max:100',
        'sms_password' => 'nullable|string|max:200',
        'sms_success_contains' => 'nullable|string|max:50',
        'sms_field_username' => 'nullable|string|max:40', 'sms_field_password' => 'nullable|string|max:40',
        'sms_field_sender' => 'nullable|string|max:40', 'sms_field_to' => 'nullable|string|max:40', 'sms_field_message' => 'nullable|string|max:40',
        'wa_phone_id' => 'nullable|string|max:40',
        'wa_token' => 'nullable|string|max:1000',
        'wa_api_version' => 'nullable|string|max:10',
        'staff_alert_phone' => ['nullable', 'string', 'regex:/^(\+?967|00967)?0?7\d{8}$/'],
        'ezee_enabled' => 'boolean',
        'ezee_api_url' => 'nullable|url|max:300',
        'ezee_hotel_code' => 'nullable|string|max:40',
        'ezee_auth_key' => 'nullable|string|max:300',
        'ezee_push_bookings' => 'boolean',
    ];

    public function edit()
    {
        $s = Setting::all_values();
        $masked = collect(Setting::SECRETS)->mapWithKeys(fn ($k) => [$k => filled($s[$k]) ? str_repeat('•', 8).Str::substr($s[$k], -4) : null]);

        return view('admin.integrations', ['s' => $s, 'masked' => $masked, 'envDriver' => config('sms.driver')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(self::FIELDS, [
            'sms_sender.regex' => 'اسم المرسل بالأحرف الإنجليزية والأرقام فقط (حتى 11 حرفاً).',
            'staff_alert_phone.regex' => 'أدخل رقم جوال يمني صحيح يبدأ بـ 7.',
        ]);
        $data['ezee_enabled'] = $request->boolean('ezee_enabled') ? '1' : '0';
        $data['ezee_push_bookings'] = $request->boolean('ezee_push_bookings') ? '1' : '0';
        // Keys left empty keep their saved value; tick "delete" to remove one.
        foreach (Setting::SECRETS as $key) {
            if (blank($data[$key] ?? null)) {
                unset($data[$key]);
            }
            if ($request->boolean("clear_{$key}")) {
                $data[$key] = '';
            }
        }
        if (filled($data['staff_alert_phone'] ?? null)) {
            $data['staff_alert_phone'] = SmsService::normalizePhone($data['staff_alert_phone']);
        }
        Setting::put(array_map(fn ($v) => $v ?? '', $data));

        return back()->with('ok', 'تم حفظ إعدادات الربط.');
    }

    public function testSms(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^(\+?967|00967)?0?7\d{8}$/'],
            'channel' => 'required|in:sms,whatsapp',
        ], ['phone.regex' => 'أدخل رقم جوال يمني صحيح يبدأ بـ 7.']);
        $sms = new SmsService(GatewayFactory::make($data['channel']));
        $message = $sms->send($data['phone'], 'test', 'رسالة تجريبية من '.config('hotel.name').'. الربط مع مزوّد الرسائل يعمل ✓');

        return back()->with('ok', $message->status === 'sent'
            ? 'نجح الإرسال إلى '.$message->to.($data['channel'] === 'sms' && (Setting::get('sms_driver') ?: config('sms.driver')) === 'log' ? ' (وضع التجربة: لم تُرسل فعلياً، تظهر في «سجل الرسائل»)' : '').'.'
            : 'فشل الإرسال: '.Str::limit((string) $message->provider_response, 250));
    }

    /** Future eZee connection: only checks that the address answers, and keeps the result. */
    public function testEzee()
    {
        $s = Setting::all_values();
        if (blank($s['ezee_api_url'])) {
            return back()->withErrors(['ezee_api_url' => 'أدخل رابط واجهة eZee أولاً.']);
        }
        try {
            $response = Http::timeout(10)->acceptJson()->get($s['ezee_api_url'], array_filter([
                'HotelCode' => $s['ezee_hotel_code'], 'APIKey' => $s['ezee_auth_key'],
            ]));
            $result = 'HTTP '.$response->status().' · '.Str::limit(trim(strip_tags($response->body())), 120);
            $ok = $response->successful();
        } catch (Throwable $e) {
            $result = 'تعذّر الاتصال: '.Str::limit($e->getMessage(), 150);
            $ok = false;
        }
        Setting::put(['ezee_last_test' => now()->format('Y-m-d H:i').' · '.$result]);

        return back()->with('ok', ($ok ? 'استجاب خادم eZee ✓ ' : 'لم ينجح الاتصال. ').$result);
    }

    public function templates()
    {
        return view('admin.templates', ['templates' => Templates::ALL]);
    }

    public function saveTemplates(Request $request)
    {
        $rules = [];
        foreach (array_keys(Templates::ALL) as $key) {
            $rules["tpl.{$key}"] = 'nullable|string|max:800';
        }
        $data = $request->validate($rules + ['on' => 'array']);
        $values = [];
        foreach (Templates::ALL as $key => [$label, $default]) {
            $text = trim(str_replace("\r\n", "\n", (string) ($data['tpl'][$key] ?? '')));
            // Same as the default (or emptied) = follow the default.
            $values["tpl_{$key}"] = $text === '' || $text === $default ? '' : $text;
            $values["tpl_{$key}_off"] = $request->boolean("on.{$key}") ? '0' : '1';
        }
        Setting::put($values);

        return back()->with('ok', 'تم حفظ نصوص الرسائل.');
    }
}
