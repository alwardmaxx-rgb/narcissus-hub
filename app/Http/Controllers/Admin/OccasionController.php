<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Occasion;
use App\Services\Sms\SmsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OccasionController extends Controller
{
    public function index(Request $request)
    {
        $today = CarbonImmutable::today();
        $occasions = Occasion::with(['booking', 'coupons' => fn ($q) => $q->latest('id')])
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('guest_name', 'like', "%{$t}%")->orWhere('phone', 'like', "%{$t}%")))
            ->get()
            ->sortBy(fn (Occasion $o) => [$o->active ? 0 : 1, $o->nextDate($today)->timestamp])->values();

        return view('admin.occasions', compact('occasions', 'today'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Occasion::updateOrCreate(['phone' => $data['phone'], 'type' => $data['type']], $data + ['active' => true]);

        return back()->with('ok', 'تم حفظ المناسبة، وسيصل التذكير والخصم تلقائياً.');
    }

    public function update(Request $request, Occasion $occasion)
    {
        $occasion->update($this->validated($request, $occasion) + ['active' => $request->boolean('active')]);

        return back()->with('ok', 'تم الحفظ.');
    }

    private function validated(Request $request, ?Occasion $occasion = null): array
    {
        $request->merge(['phone' => preg_replace('/[\s\-()]/', '', (string) $request->input('phone'))]);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Occasion::TYPES))],
            'guest_name' => 'required|string|max:120',
            'phone' => ['required', 'regex:/^(\+?967|00967)?0?7\d{8}$/'],
            'date' => 'required|date|after:1950-01-01|before:+1 year',
            'notes' => 'nullable|string|max:200',
        ], ['phone.regex' => 'أدخل رقم جوال يمني صحيح يبدأ بـ 7.']);
        $data['phone'] = SmsService::normalizePhone($data['phone']);

        return $data;
    }
}
