<?php

namespace App\Support;

use App\Models\User;

/**
 * The Android staff app («طاقم نارسس») opens the same pages as the website inside a WebView
 * whose user agent carries "NarcissusStaff/". There the pages are drawn with the mobile app
 * views (resources/views/app); in a normal browser nothing changes.
 */
class StaffApp
{
    public const AGENT = 'NarcissusStaff/';

    /** Website view => app view. */
    private const VIEWS = [
        'admin.login' => 'app.login',
        'admin.payments' => 'app.payments',
        'admin.orders' => 'app.orders',
        'admin.menu' => 'app.menu',
        'admin.bookings' => 'app.bookings',
        'admin.booking' => 'app.booking',
        'staff.requests' => 'app.requests',
        'staff.tasks' => 'app.tasks',
        'staff.rooms' => 'app.rooms',
    ];

    public static function active(): bool
    {
        $request = request();

        return $request !== null && str_contains((string) $request->userAgent(), self::AGENT);
    }

    public static function view(string $name): string
    {
        return self::active() ? (self::VIEWS[$name] ?? $name) : $name;
    }

    /**
     * The sections of the app this user may open, in order. Each: [route, label, icon, active-route pattern].
     *
     * @return list<array{route:string,label:string,icon:string,match:string}>
     */
    public static function sections(User $user): array
    {
        $all = [
            // Order matters: the first one is where the employee lands.
            ['payments.review', 'admin.payments', 'الدفع', '💳', 'admin.payments*'],
            ['bookings.manage', 'admin.bookings', 'الحجوزات', '📅', 'admin.bookings*'],
            ['orders.manage', 'admin.orders', 'المطعم', '🍽', 'admin.orders*'],
            ['tasks', 'staff.tasks', 'المهام', '✓', 'staff.tasks*'],
            ['requests.handle', 'staff.requests', 'طلبات الغرف', '🛎️', 'staff.requests*'],
            ['staff.app', 'staff.rooms', 'الغرف', '▦', 'staff.rooms*'],
            ['menu.manage', 'admin.menu', 'المنيو', '📋', 'admin.menu*'],
        ];
        $out = [];
        foreach ($all as [$ability, $route, $label, $icon, $match]) {
            $allowed = $ability === 'tasks'
                ? $user->hasPermission('staff.app') && in_array($user->role, ['housekeeping', 'supervisor', 'manager', 'admin'], true)
                : $user->hasPermission($ability);
            // The accountant reads bookings too (to check a payment against its booking).
            if ($route === 'admin.bookings' && ! $allowed) {
                $allowed = $user->hasPermission('admin.panel');
            }
            if ($allowed) {
                $out[] = ['route' => $route, 'label' => $label, 'icon' => $icon, 'match' => $match];
            }
        }

        return $out;
    }

    /** Section names for the Flutter app, in the same order and by the same rules: payments, bookings, orders... */
    public static function sectionKeys(User $user): array
    {
        return array_map(fn (array $section): string => substr($section['route'], strpos($section['route'], '.') + 1), self::sections($user));
    }

    /** The first page the app opens for this user. */
    public static function home(User $user): string
    {
        $first = self::sections($user)[0] ?? null;

        return $first ? route($first['route']) : route('app.account');
    }
}
