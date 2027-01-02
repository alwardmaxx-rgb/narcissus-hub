<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Room;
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
            'content' => 'array',
            'content.*' => 'nullable|string|max:5000',
        ], ['content.*.max' => 'النص طويل جداً. اختصر المكونات أو الخدمات أو التعليمات.']);
        $content = $data['content'] ?? [];
        unset($data['content']);
        if ($facility) {
            $facility->update($data);
        } else {
            $facility = Facility::create($data);
        }
        if ($content) {
            $facility->saveContent($content);
        }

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

    public function rooms()
    {
        return view('admin.rooms', ['facilities' => Facility::with('rooms')->orderBy('kind')->get()]);
    }

    /** Add room numbers in bulk: "101-110, 201, 202" or "C1, C2". */
    public function storeRooms(Request $request)
    {
        $data = $request->validate(['facility_id' => 'required|exists:facilities,id', 'numbers' => 'required|string|max:1000', 'floor' => 'nullable|string|max:20']);
        $numbers = collect(preg_split('/[\s,،]+/u', $data['numbers'], -1, PREG_SPLIT_NO_EMPTY))->flatMap(function ($part) {
            if (preg_match('/^(\d+)-(\d+)$/', $part, $m) && $m[2] >= $m[1] && $m[2] - $m[1] <= 200) {
                return array_map('strval', range((int) $m[1], (int) $m[2]));
            }

            return [mb_substr($part, 0, 20)];
        })->unique();

        $added = 0;
        foreach ($numbers as $number) {
            $room = Room::firstOrCreate(['facility_id' => $data['facility_id'], 'number' => $number], ['floor' => $data['floor'] ?? null]);
            $added += $room->wasRecentlyCreated ? 1 : 0;
        }
        $facility = Facility::find($data['facility_id']);
        $count = $facility->rooms()->where('active', true)->count();
        $warn = $count !== $facility->units ? " تنبيه: عدد الوحدات في المرفق {$facility->units} وعدد الغرف المفعّلة {$count}." : '';

        return back()->with('ok', "أُضيفت {$added} غرفة.{$warn}");
    }

    public function updateRoom(Request $request, Room $room)
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:20', Rule::unique('rooms')->where('facility_id', $room->facility_id)->ignore($room->id)],
            'floor' => 'nullable|string|max:20',
            'status' => ['required', Rule::in(array_keys(Room::STATUSES))],
            'active' => 'boolean',
        ]);
        $room->update($data + ['active' => $request->boolean('active')]);

        return back()->with('ok', "تم حفظ الغرفة {$room->number}.");
    }
}
