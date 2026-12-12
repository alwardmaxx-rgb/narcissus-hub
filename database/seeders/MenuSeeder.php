<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use Illuminate\Database\Seeder;

/**
 * The restaurant & cafeteria menu (prices in YER, calories approximate), from the printed menu.
 * Runs only when the menu is empty, so prices edited in /admin/menu are never overwritten.
 * Tortilla has no price on the printed menu: guests see it without a price and cannot order it until one is set in /admin/menu.
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        if (MenuCategory::exists()) {
            return;
        }

        foreach ([
            ['البيتزا', 'Pizza', [
                ['بيتزا محشية الأطراف', 'Stuffed Crust Pizza', 5000, 2400, 'stuffed-crust-pizza.jpg'],
                ['بيتزا دجاج كبير', 'Chicken Pizza (L)', 4000, 2000, 'chicken-pizza-l.jpg'],
                ['بيتزا دجاج وسط', 'Chicken Pizza (M)', 3500, 1500, 'chicken-pizza-m.jpg'],
                ['بيتزا بالتونة كبير', 'Tuna Pizza (L)', 4000, 1900, 'tuna-pizza-l.jpg'],
                ['بيتزا بالتونة وسط', 'Tuna Pizza (M)', 3500, 1400, 'tuna-pizza-m.jpg'],
                ['بيتزا بالخضار كبير', 'Vegetable Pizza (L)', 4000, 1700, 'vegetable-pizza-l.jpg'],
                ['بيتزا بالخضار وسط', 'Vegetable Pizza (M)', 3500, 1250, 'vegetable-pizza-m.jpg'],
                ['بيتزا مشكل كبير', 'Mixed Pizza (L)', 4000, 2200, 'mixed-pizza-l.jpg'],
                ['بيتزا مشكل وسط', 'Mixed Pizza (M)', 3500, 1650, 'mixed-pizza-m.jpg'],
                ['بيتزا بالجبن كبير', 'Cheese Pizza (L)', 4000, 2000, 'cheese-pizza-l.jpg'],
                ['بيتزا بالجبن وسط', 'Cheese Pizza (M)', 3500, 1500, 'cheese-pizza-m.jpg'],
                ['بيتزا نقانق كبير', 'Sausage Pizza (L)', 4000, 2300, 'sausage-pizza-l.jpg'],
                ['بيتزا نقانق وسط', 'Sausage Pizza (M)', 3500, 1700, 'sausage-pizza-m.jpg'],
                ['بيتزا بيبروني كبير', 'Pepperoni Pizza (L)', 4000, 2300, 'pepperoni-pizza-l.jpg'],
                ['بيتزا بيبروني وسط', 'Pepperoni Pizza (M)', 3500, 1700, 'pepperoni-pizza-m.jpg'],
                ['بيتزا الفصول الأربعة كبير', 'Four Seasons Pizza (L)', 4500, 2100, 'four-seasons-pizza-l.jpg'],
                ['بيتزا الفصول الأربعة وسط', 'Four Seasons Pizza (M)', 4000, 1550, 'four-seasons-pizza-m.jpg'],
            ]],
            ['البروست', 'Broast', [
                ['بروست 2 قطع', 'Broast 2 pcs', 1300, 550, 'broast-2-pcs.jpg'],
                ['بروست 4 قطع', 'Broast 4 pcs', 2600, 1100, 'broast-4-pcs.jpg'],
                ['بروست 8 قطع', 'Broast 8 pcs', 5200, 2200, 'broast-8-pcs.jpg'],
                ['نفر شيبس', 'Fries', 500, 320, 'fries.jpg'],
                ['نفر شيبس بالجبن', 'Cheese Fries', 800, 480, 'cheese-fries.jpg'],
                ['طبق أصابع دجاج', 'Chicken Fingers Plate', 1700, 650, 'chicken-fingers-plate.jpg'],
                ['تشيكن فرايز', 'Chicken Fries', 1800, 600, 'chicken-fries.jpg'],
            ]],
            ['السندوتشات', 'Sandwiches', [
                ['برجر دجاج', 'Chicken Burger', 1700, 550, 'chicken-burger.jpg'],
                ['برجر دجاج دبل', 'Double Chicken Burger', 2200, 850, 'double-chicken-burger.jpg'],
                ['برجر اسماش', 'Smash Burger', 2500, 750, 'smash-burger.jpg'],
                ['بيف برجر', 'Beef Burger', 1800, 600, 'beef-burger.jpg'],
                ['كساديا', 'Quesadilla', 1800, 650, 'quesadilla.jpg'],
                ['تورتيلا', 'Tortilla', null, 550, 'tortilla.jpg'],
                ['سوبر كرنشي', 'Super Crunchy', 1700, 650, 'super-crunchy.jpg'],
                ['فهيتا', 'Fajita', 1600, 550, 'fajita.jpg'],
                ['كرسبي رول', 'Crispy Roll', 1700, 600, 'crispy-roll.jpg'],
                ['برجر زنجر', 'Zinger Burger', 1700, 650, 'zinger-burger.jpg'],
                ['سندوتش شاورما', 'Shawarma Sandwich', 500, 350, 'shawarma-sandwich.jpg'],
                ['طبق شاورما', 'Shawarma Plate', 2500, 900, 'shawarma-plate.jpg'],
                ['شاورما عربي', 'Arabic Shawarma', 1500, 700, 'arabic-shawarma.jpg'],
                ['شاورما جامبو', 'Jumbo Shawarma', 1000, 600, 'jumbo-shawarma.jpg'],
                ['سندوتش كلوب', 'Club Sandwich', 1000, 600, 'club-sandwich.jpg'],
                ['مكسيكان', 'Mexican', 1700, 600, 'mexican.jpg'],
            ]],
            ['الإضافات', 'Extras', [
                ['صوص رنش', 'Ranch Sauce', 200, 150, 'ranch-sauce.jpg'],
                ['صوص شيبوتل', 'Chipotle Sauce', 200, 140, 'chipotle-sauce.jpg'],
                ['صوص شيدر', 'Cheddar Sauce', 200, 120, 'cheddar-sauce.jpg'],
                ['صحن سبايسي', 'Spicy Sauce', 200, 100, 'spicy-sauce.jpg'],
                ['صحن ثوم', 'Garlic Sauce', 200, 180, 'garlic-sauce.jpg'],
                ['سحاوق جبن', 'Cheese Sahawiq', 400, 120, 'cheese-sahawiq.jpg'],
                ['سحاوق عادي', 'Sahawiq', 200, 40, 'sahawiq.jpg'],
            ]],
            ['الحلويات', 'Sweets', [
                ['ترتة 10x10', 'Cake 10x10', 2000, 2400, 'cake-10x10.jpg'],
                ['ترتة 10x15', 'Cake 15x15', 4000, 3600, 'cake-15x15.jpg'],
                ['بسبوسة', 'Basbousa', 150, 180, 'basbousa.jpg'],
                ['طرمبة', 'Tulumba', 50, 60, 'tulumba.jpg'],
                ['زنود الست', 'Zunood Al-Sit', 50, 90, 'zunood-al-sit.jpg'],
                ['جاتو لوتس', 'Lotus Gateau', 600, 350, 'lotus-gateau.jpg'],
                ['ترلجيه', 'Trileçe', 700, 380, 'trile-e.jpg'],
                ['تشيز كيك', 'Cheesecake', 500, 400, 'cheesecake.jpg'],
            ]],
            ['المخبوزات', 'Bakery', [
                ['ملوح دبل', 'Double Malawah', 600, 700, 'double-malawah.jpg'],
                ['ملوح صغير', 'Small Malawah', 400, 400, 'small-malawah.jpg'],
                ['عريكة', 'Areeka', 1500, 900, 'areeka.jpg'],
                ['فتة تمر', 'Date Fatta', 600, 750, 'date-fatta.jpg'],
                ['فتة موز', 'Banana Fatta', 500, 650, 'banana-fatta.jpg'],
                ['فتة دخن', 'Millet Fatta', 300, 500, 'millet-fatta.jpg'],
                ['معصوب بالعسل', 'Masoub with Honey', 1500, 900, 'masoub-with-honey.jpg'],
                ['فتة دخن بالقشطة والعسل', 'Millet Fatta, Cream & Honey', 1500, 850, 'millet-fatta-cream-honey.jpg'],
                ['فتة مرق', 'Maraq Fatta', 600, 550, 'maraq-fatta.jpg'],
                ['خبز شوفان شعير', 'Oat & Barley Bread', 150, 150, 'oat-barley-bread.jpg'],
            ]],
        ] as $c => [$name, $nameEn, $items]) {
            $category = MenuCategory::create(['name' => $name, 'name_en' => $nameEn, 'sort' => $c]);
            foreach ($items as $i => [$item, $itemEn, $price, $kcal, $image]) {
                $category->items()->create([
                    'name' => $item, 'name_en' => $itemEn, 'price' => $price, 'kcal' => $kcal,
                    'image' => $image, 'sort' => $i, 'available' => true,
                ]);
            }
        }
    }
}
