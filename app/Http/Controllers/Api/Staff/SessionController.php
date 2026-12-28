<?php

namespace App\Http\Controllers\Api\Staff;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\StaffAppController;
use App\Models\AppToken;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\MenuOrder;
use App\Models\Payment;
use App\Models\Room;
use App\Models\ServiceRequest;
use App\Models\StaffTask;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Support\StaffApp;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Staff app: signing in, who the employee is, and their home screen. */
class SessionController extends Controller
{
    /** Abilities the app needs to know to show or hide buttons. The server checks them again on every action. */
    private const ABILITIES = ['bookings.manage', 'payments.review', 'orders.manage', 'menu.manage', 'requests.handle', 'staff.app', 'tasks.assign', 'settings.manage'];

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => 'required|string|max:190', 'password' => 'required|string', 'device' => 'nullable|string|max:150']);
        // Employees type their address with or without capitals.
        $user = User::whereRaw('lower(email) = ?', [mb_strtolower(trim($data['email']))])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'البريد أو كلمة المرور غير صحيحة.']);
        }
        if (! StaffApp::sections($user)) {
            throw ValidationException::withMessages(['email' => 'هذا الحساب ليس له قسم في التطبيق. راجع المدير.']);
        }

        return response()->json(['token' => AppToken::issue($user, $data['device'] ?? null), 'user' => self::profile($user)]);
    }

    /** The home screen: profile (roles can change), what is waiting, and today's numbers for this role. */
    public function home(Request $request, StaffAppController $app, AvailabilityService $availability): JsonResponse
    {
        $user = $request->user();
        $feed = $app->feed($request)->getData(true);

        return response()->json([
            'user' => self::profile($user),
            'counts' => (object) $feed['counts'],
            'items' => $feed['items'],
            'stats' => $this->stats($user),
            'occupancy' => $user->hasPermission('bookings.manage') ? $this->occupancy($availability) : [],
        ]);
    }

    /** @return array<string, mixed> */
    public static function profile(User $user): array
    {
        return [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'role' => $user->role, 'role_label' => User::ROLES[$user->role] ?? $user->role,
            'sections' => StaffApp::sectionKeys($user),
            'can' => array_values(array_filter(self::ABILITIES, fn (string $ability): bool => $user->hasPermission($ability))),
        ];
    }

    /** @return list<array{key: string, label: string, value: int, money: bool}> */
    private function stats(User $user): array
    {
        $today = CarbonImmutable::today();
        $stat = fn (string $key, string $label, int $value, bool $money = false): array => compact('key', 'label', 'value', 'money');
        $stats = [];

        if ($user->hasPermission('payments.review')) {
            $verified = fn ($from): int => (int) Payment::where('status', 'verified')->where('reviewed_at', '>=', $from)->sum('amount');
            $stats[] = $stat('revenue_today', 'مقبوضات اليوم', $verified($today), true);
            $stats[] = $stat('revenue_month', 'مقبوضات الشهر', $verified($today->startOfMonth()), true);
        }
        if ($user->hasPermission('bookings.manage')) {
            $confirmed = fn () => Booking::where('status', BookingStatus::Confirmed);
            $stats[] = $stat('arrivals', 'وصول اليوم', $confirmed()->whereDate('start_date', $today)->count());
            $stats[] = $stat('departures', 'مغادرة اليوم', $confirmed()->whereDate('end_date', $today)->whereNull('checked_out_at')->count());
        }
        if ($user->hasPermission('orders.manage')) {
            $stats[] = $stat('orders_open', 'طلبات مفتوحة', MenuOrder::whereIn('status', ['new', 'preparing', 'on_the_way'])->count());
            $stats[] = $stat('orders_total', 'مبيعات المطعم اليوم', (int) MenuOrder::where('created_at', '>=', $today)->where('status', 'delivered')->sum('total'), true);
        }
        if (in_array('tasks', StaffApp::sectionKeys($user), true)) {
            $tasks = StaffTask::visibleTo($user);
            $stats[] = $stat('tasks_open', 'مهام اليوم', (clone $tasks)->active()->whereDate('due_date', '<=', $today)->count());
            $stats[] = $stat('tasks_done', 'أُنجزت اليوم', (clone $tasks)->where('status', 'done')->whereDate('done_at', $today)->count());
        }
        if ($user->hasPermission('requests.handle')) {
            $stats[] = $stat('requests_open', 'طلبات غرف مفتوحة', ServiceRequest::visibleTo($user)->whereIn('status', ['new', 'in_progress'])->count());
        }
        if ($user->hasPermission('staff.app')) {
            $stats[] = $stat('rooms_dirty', 'غرف تحتاج تنظيف', Room::where('active', true)->whereIn('status', ['dirty', 'cleaning'])->count());
        }

        return $stats;
    }

    /** @return list<array{name: string, used: int, units: int}> */
    private function occupancy(AvailabilityService $availability): array
    {
        $today = CarbonImmutable::today();

        return Facility::where('active', true)->orderBy('kind')->get()->map(fn (Facility $facility): array => [
            'name' => $facility->name,
            'used' => $facility->units - $availability->freeUnits($facility, $today, $facility->isNightly() ? $today->addDay() : $today),
            'units' => $facility->units,
        ])->all();
    }
}
