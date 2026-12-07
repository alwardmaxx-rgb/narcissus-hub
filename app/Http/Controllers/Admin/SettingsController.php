<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\SmsMessage;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Sms\SmsService;
use App\Services\Wallets\WalletRegistry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function facilities()
    {
        return view('admin.facilities', ['facilities' => Facility::orderBy('kind')->get()]);
    }

    public function saveFacility(Request $request, ?Facility $facility = null)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Facility::KINDS))],
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
            'units' => 'required|integer|min:1',
            'price' => 'required|integer|min:0',
            'price_unit' => 'required|in:night,day,person',
            'deposit_percent' => 'required|integer|min:1|max:100',
            'max_guests' => 'nullable|integer|min:1',
            'active' => 'required|boolean',
        ]);
        $facility ? $facility->update($data) : Facility::create($data);

        return back()->with('ok', 'تم الحفظ.');
    }

    public function wallets()
    {
        return view('admin.wallets', ['wallets' => Wallet::orderBy('name')->get()]);
    }

    public function saveWallet(Request $request, ?Wallet $wallet = null)
    {
        $data = $request->validate([
            'code' => ['required', 'regex:/^[a-z0-9_]+$/', Rule::unique('wallets')->ignore($wallet)],
            'name' => 'required|string|max:60',
            'merchant_number' => 'required|string|max:40',
            'merchant_name' => 'nullable|string|max:120',
            'adapter' => ['required', Rule::in(array_keys(WalletRegistry::ADAPTERS))],
            'active' => 'required|boolean',
        ]);
        $wallet ? $wallet->update($data) : Wallet::create($data);

        return back()->with('ok', 'تم الحفظ.');
    }

    public function users()
    {
        return view('admin.users', ['users' => User::orderBy('name')->get()]);
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users',
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => 'required|string|min:8',
        ]);
        User::create($data);

        return back()->with('ok', 'تمت إضافة المستخدم.');
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => 'nullable|string|min:8',
        ]);
        if ($user->is($request->user()) && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => 'لا يمكنك إزالة صلاحية المدير العام عن نفسك.']);
        }
        $user->role = $data['role'];
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('ok', 'تم الحفظ.');
    }

    public function sms()
    {
        return view('admin.sms', ['messages' => SmsMessage::latest()->paginate(50)]);
    }

    /** Sends one message through the configured provider so the admin can check the connection. */
    public function testSms(Request $request, SmsService $sms)
    {
        $data = $request->validate(
            ['phone' => ['required', 'string', 'regex:/^(\+?967|00967)?0?7\d{8}$/']],
            ['phone.regex' => 'أدخل رقم جوال يمني صحيح يبدأ بـ 7.'],
        );
        $message = $sms->send($data['phone'], 'test', 'رسالة تجريبية من '.config('hotel.name').'. الربط مع مزوّد الرسائل يعمل.');

        return back()->with('ok', $message->status === 'sent'
            ? 'أُرسلت الرسالة التجريبية إلى '.$message->to.'.'
            : 'فشل الإرسال: '.\Illuminate\Support\Str::limit((string) $message->provider_response, 200));
    }
}
