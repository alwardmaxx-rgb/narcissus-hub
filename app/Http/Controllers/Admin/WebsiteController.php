<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SiteEditor;
use InvalidArgumentException;
use Illuminate\Http\Request;

class WebsiteController extends Controller
{
    public function edit(SiteEditor $editor)
    {
        return view('admin.website', ['s' => Setting::all_values(), 'pages' => $editor->pages()]);
    }

    public function page(Request $request, SiteEditor $editor)
    {
        try {
            return view('admin.website-page', ['page' => $editor->load((string) $request->query('path'))]);
        } catch (InvalidArgumentException) {
            abort(404);
        }
    }

    public function savePage(Request $request, SiteEditor $editor)
    {
        $request->validate([
            'path' => 'required|string',
            'title' => 'nullable|string|max:160',
            'description' => 'nullable|string|max:320',
            'texts' => 'array', 'texts.*' => 'nullable|string|max:3000',
            'images' => 'array', 'images.*.alt' => 'nullable|string|max:200',
            'images.*.file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], ['images.*.file.image' => 'الملف يجب أن يكون صورة.', 'images.*.file.max' => 'حجم الصورة أكبر من 5 ميجابايت.']);

        try {
            $images = [];
            foreach (array_unique(array_merge(array_keys($request->input('images', [])), array_keys($request->file('images', [])))) as $i) {
                $images[$i] = ['alt' => $request->input("images.$i.alt"), 'file' => $request->file("images.$i.file")];
            }
            $changed = $editor->save($request->input('path'), $request->input('title'), $request->input('description'), $request->input('texts', []), $images);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        return back()->with('ok', $changed ? "تم حفظ {$changed} تعديل، وظهر على الموقع." : 'لم يتغير شيء.');
    }

    public function undoPage(Request $request, SiteEditor $editor)
    {
        try {
            $done = $editor->undo((string) $request->input('path'));
        } catch (InvalidArgumentException) {
            abort(404);
        }

        return back()->with('ok', $done ? 'تم التراجع عن آخر حفظ.' : 'لا توجد نسخة سابقة.');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'online_booking' => 'boolean',
            'staff_sms' => 'boolean',
            'occasions_enabled' => 'boolean',
            'anniversary_percent' => 'nullable|integer|min:1|max:90',
            'coupon_days' => 'nullable|integer|min:1|max:365',
            // Guest stay (all optional so older forms keep working)
            'wifi_password' => 'nullable|string|max:60',
            'map_link' => 'nullable|url|max:300',
            'google_review_url' => 'nullable|url|max:300',
            'next_visit_percent' => 'nullable|integer|min:0|max:90',
            'winback_percent' => 'nullable|integer|min:0|max:90',
            'winback_days' => 'nullable|integer|min:30|max:730',
            'points_per_night' => 'nullable|integer|min:0|max:1000',
            'points_for_discount' => 'nullable|integer|min:1|max:100000',
            'points_discount_percent' => 'nullable|integer|min:1|max:90',
            'points_for_free_night' => 'nullable|integer|min:1|max:100000',
            'late_checkout_fee' => 'nullable|integer|min:0',
            'id_keep_days' => 'nullable|integer|min:1|max:365',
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
        $data['occasions_enabled'] = $request->boolean('occasions_enabled') ? '1' : '0';
        $data['staff_sms'] = $request->boolean('staff_sms') ? '1' : '0';
        $data['announcement_enabled'] = $request->boolean('announcement_enabled') ? '1' : '0';
        foreach (['anniversary_percent', 'coupon_days', 'next_visit_percent', 'winback_percent', 'winback_days', 'points_per_night',
            'points_for_discount', 'points_discount_percent', 'points_for_free_night', 'late_checkout_fee', 'id_keep_days', 'map_link'] as $key) {
            if (($data[$key] ?? null) === null) {
                unset($data[$key]); // keep the current value when the field was not sent
            }
        }
        Setting::put(array_map(fn ($v) => (string) $v, $data));

        return back()->with('ok', 'تم حفظ إعدادات الموقع. تظهر التغييرات للزوار فوراً.');
    }
}
