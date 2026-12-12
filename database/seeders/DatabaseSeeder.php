<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Starter data. Prices and counts are placeholders: set the real ones from /admin/facilities.
     * The admin password comes from ADMIN_PASSWORD in .env.
     */
    public function run(): void
    {
        User::firstOrCreate(['email' => env('ADMIN_EMAIL', 'admin@narcissussanaa.net')], [
            'name' => 'المدير العام',
            'role' => 'admin',
            'password' => env('ADMIN_PASSWORD') ?: throw new \RuntimeException('Set ADMIN_PASSWORD in .env before seeding.'),
        ]);

        foreach ([
            ['jaib', 'جيب'], ['floosak', 'فلوسك'], ['kuraimi', 'الكريمي (إم فلوس)'],
            ['jawali', 'جوالي'], ['onecash', 'ون كاش'],
        ] as [$code, $name]) {
            Wallet::firstOrCreate(['code' => $code], ['name' => $name, 'merchant_number' => 'ضع رقم التاجر', 'adapter' => 'manual', 'active' => false]);
        }

        if (Facility::count() === 0) {
            foreach ([
                ['room', 'غرفة مزدوجة', 10, 'night', 100, 2],
                ['chalet', 'شاليه عائلي', 3, 'night', 50, 6],
                ['hall', 'قاعة المناسبات', 1, 'day', 30, 300],
                ['pool', 'دخول المسبح', 50, 'person', 100, null],
                ['package', 'باقة شهر العسل', 2, 'night', 50, 2],
                ['restaurant', 'حجز طاولة في المطعم', 15, 'day', 100, 8],
            ] as [$kind, $name, $units, $unit, $deposit, $max]) {
                Facility::create(['kind' => $kind, 'name' => $name, 'units' => $units, 'price' => 0, 'price_unit' => $unit,
                    'deposit_percent' => $deposit, 'max_guests' => $max, 'active' => false]);
            }
        }

        $this->call(MenuSeeder::class);
    }
}
