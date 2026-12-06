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

        foreach ([['accountant', 'المحاسب التجريبي'], ['reception', 'الاستقبال التجريبي'], ['manager', 'مدير المرفق التجريبي']] as [$role, $name]) {
            User::firstOrCreate(['email' => "{$role}@demo.test"], ['name' => $name, 'role' => $role, 'password' => 'demo12345']);
        }
    }
}
