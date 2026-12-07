<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class WebsiteController extends Controller
{
    public function edit()
    {
        $pages = collect(glob(public_path('{index.html,*/index.html,*/*/index.html}'), GLOB_BRACE))
            ->map(function ($file) {
                preg_match('#<title>(.*?)</title>#s', file_get_contents($file), $m);
                $path = '/'.ltrim(str_replace([public_path(), 'index.html'], '', $file), '/');

                return ['path' => $path, 'title' => html_entity_decode($m[1] ?? $path)];
            })->sortBy('path')->values();

        return view('admin.website', ['s' => Setting::all_values(), 'pages' => $pages]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'online_booking' => 'boolean',
            'staff_sms' => 'boolean',
            'announcement_enabled' => 'boolean',
            'announcement_text' => 'nullable|string|max:200',
            'announcement_link' => ['nullable', 'string', 'max:200', 'regex:#^(/|https://)#'],
            'booking_notice' => 'nullable|string|max:500',
            'contact_phone' => ['required', 'regex:/^0?7\d{8}$/'],
            'whatsapp' => ['required', 'regex:/^9677\d{8}$/'],
        ], [
            'announcement_link.regex' => 'الرابط يجب أن يبدأ بـ / أو https://',
            'contact_phone.regex' => 'رقم التواصل يجب أن يكون رقم جوال يمني يبدأ بـ 7.',
            'whatsapp.regex' => 'رقم واتساب بالصيغة الدولية مثل 967778880838.',
        ]);

        $data['online_booking'] = $request->boolean('online_booking') ? '1' : '0';
        $data['staff_sms'] = $request->boolean('staff_sms') ? '1' : '0';
        $data['announcement_enabled'] = $request->boolean('announcement_enabled') ? '1' : '0';
        Setting::put(array_map(fn ($v) => (string) $v, $data));

        return back()->with('ok', 'تم حفظ إعدادات الموقع. تظهر التغييرات للزوار فوراً.');
    }
}
