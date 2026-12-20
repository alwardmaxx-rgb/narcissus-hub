<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;

/** Sample prices, wallets and staff for trying the system. Never run this on the live site. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('DemoSeeder is for test environments only.');
        }

        $prices = ['room' => 25000, 'chalet' => 60000, 'hall' => 400000, 'pool' => 3000, 'package' => 90000, 'restaurant' => 0];
        foreach (Facility::all() as $facility) {
            $facility->update(['price' => $prices[$facility->kind] ?? 10000, 'active' => true]);
        }

        Wallet::query()->each(fn (Wallet $w, int $i) => $w->update(['merchant_number' => '70000000'.$i, 'merchant_name' => 'فندق نارسس (تجريبي)', 'active' => true]));

        // Room numbers so bookings hold real rooms and the staff app has a board.
        foreach (Facility::whereIn('kind', ['room', 'chalet', 'package'])->get() as $facility) {
            $numbers = match ($facility->kind) {
                'room' => range(101, 100 + $facility->units),
                'chalet' => array_map(fn ($i) => "C{$i}", range(1, $facility->units)),
                default => array_map(fn ($i) => "H{$i}", range(1, $facility->units)),
            };
            foreach ($numbers as $n) {
                \App\Models\Room::firstOrCreate(['facility_id' => $facility->id, 'number' => (string) $n]);
            }
        }

        // A few sample bookings so the dashboard and calendar are not empty.
        $room = Facility::where('kind', 'room')->first();
        $chalet = Facility::where('kind', 'chalet')->first();
        $samples = [
            [$room, 'محمد الحمادي', '771000001', 0, 2, 'confirmed', 'phone'],
            [$room, 'علي الشامي', '771000002', -1, 1, 'confirmed', 'website'],
            [$chalet, 'أسرة العريقي', '771000003', 2, 1, 'confirmed', 'website'],
            [$room, 'خالد الصنعاني', '771000004', 4, 3, 'under_review', 'website'],
        ];
        foreach (array_filter($samples, fn ($s) => $s[0]) as $i => [$facility, $name, $phone, $in, $nights, $status, $source]) {
            $start = today()->addDays($in);
            $total = $facility->price * $nights;
            \App\Models\Booking::firstOrCreate(['code' => 'NRDEMO'.$i], [
                'source' => $source, 'facility_id' => $facility->id, 'guest_name' => $name, 'guest_phone' => $phone,
                'start_date' => $start, 'end_date' => $start->copy()->addDays($nights), 'quantity' => 1, 'guests' => 2,
                'total' => $total, 'amount_due_now' => intdiv($total * $facility->deposit_percent, 100),
                'amount_paid' => $status === 'confirmed' ? intdiv($total * $facility->deposit_percent, 100) : 0,
                'status' => $status, 'confirmed_at' => $status === 'confirmed' ? now() : null,
            ]);
        }
        foreach (\App\Models\Booking::where('status', 'confirmed')->get() as $booking) {
            app(\App\Services\HousekeepingService::class)->onConfirmed($booking);
        }
        // Guests who already arrived: their rooms were prepared.
        \App\Models\StaffTask::where('type', 'prepare')->whereDate('due_date', '<', today())->update(['status' => 'done', 'done_at' => now()]);

        // Room-service menu, one QR token per room, and a guest who is in the hotel now (NRDEMO1).
        foreach ([
            ['food', 'فطور يمني (فول، بيض، خبز، شاي)', 3500], ['food', 'عصير برتقال طازج', 1200], ['food', 'شاي عدني', 500],
            ['food', 'قهوة', 700], ['food', 'ماء (عبوة)', 300], ['food', 'سلتة', 3000],
            ['housekeeping', 'مناشف إضافية', 0], ['housekeeping', 'تنظيف الغرفة', 0], ['housekeeping', 'أدوات استحمام', 0], ['housekeeping', 'وسادة / بطانية إضافية', 0],
            ['maintenance', 'المكيف', 0], ['maintenance', 'الإضاءة / الكهرباء', 0], ['maintenance', 'الحمام / الماء', 0], ['maintenance', 'التلفزيون / الواي فاي', 0],
        ] as $i => [$category, $name, $price]) {
            \App\Models\ServiceItem::firstOrCreate(['category' => $category, 'name' => $name], ['price' => $price, 'sort' => $i]);
        }
        \App\Models\Room::whereNull('token')->get()->each(fn ($r) => $r->qrUrl());
        \App\Models\Setting::put(array_filter(['wifi_password' => \App\Models\Setting::get('wifi_password') ?: 'Narcissus2026']));
        if ($staying = \App\Models\Booking::where('code', 'NRDEMO1')->first()) {
            $staying->checked_in_at ??= now()->subDay();
            $staying->save();
            $guest = \App\Models\Guest::forBooking($staying);
            if (! $guest->transactions()->exists()) {
                app(\App\Services\GuestService::class)->addPoints($guest, 120, 'رصيد افتتاحي تجريبي');
                $guest->update(['stays' => 2, 'last_stay_on' => today()->subMonths(2)]);
            }
        }

        foreach ([['accountant', 'المحاسب التجريبي'], ['reception', 'الاستقبال التجريبي'], ['manager', 'مدير المرفق التجريبي'], ['supervisor', 'مشرف التدبير التجريبي'], ['housekeeping', 'عامل النظافة التجريبي'], ['restaurant', 'المطعم التجريبي'], ['room_service', 'خدمة الغرف التجريبي']] as [$role, $name]) {
            User::firstOrCreate(['email' => "{$role}@demo.test"], ['name' => $name, 'role' => $role, 'password' => 'demo12345']);
        }
    }
}
