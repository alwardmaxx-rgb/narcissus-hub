<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Occasion;
use App\Models\Setting;
use App\Services\Sms\SmsService;
use App\Services\Sms\Templates;
use Carbon\CarbonImmutable;

/**
 * Wedding anniversaries: an SMS the day before and on the day, with a personal discount code
 * from the hotel that only the guest's own phone number can use when booking.
 */
class OccasionService
{
    public function __construct(private SmsService $sms) {}

    public function sendDue(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $sent = ['before' => 0, 'day' => 0];
        if (Setting::get('occasions_enabled') !== '1' || $now->format('H:i') < config('hotel.occasion_reminder_time')) {
            return $sent;
        }
        $today = $now->startOfDay();

        foreach (Occasion::where('active', true)->get() as $occasion) {
            $next = $occasion->nextDate($today);
            if ($next->equalTo($today->addDay()) && $occasion->reminded_before_year !== $next->year) {
                $this->greet($occasion, $next, 'before');
                $occasion->update(['reminded_before_year' => $next->year]);
                $sent['before']++;
            } elseif ($next->equalTo($today) && $occasion->reminded_day_year !== $next->year) {
                $this->greet($occasion, $next, 'day');
                $occasion->update(['reminded_day_year' => $next->year]);
                $sent['day']++;
            }
        }

        return $sent;
    }

    /** One code per occasion per year, created with the first message of that year. */
    public function couponFor(Occasion $occasion, CarbonImmutable $on): Coupon
    {
        $existing = $occasion->coupons()->whereYear('created_at', $on->year)->latest('id')->first()
            ?? $occasion->coupons()->whereDate('expires_on', '>=', $on->subDay())->latest('id')->first();

        return $existing ?? Coupon::create([
            'code' => Coupon::newCode(),
            'occasion_id' => $occasion->id,
            'phone' => $occasion->phone,
            'percent' => max(1, min(90, (int) Setting::get('anniversary_percent'))),
            'reason' => Occasion::TYPES[$occasion->type] ?? null,
            'expires_on' => $on->addDays(max(1, (int) Setting::get('coupon_days'))),
        ]);
    }

    /** Message from the editable templates (wedding_before, wedding_day, birthday_before, birthday_day). */
    private function greet(Occasion $o, CarbonImmutable $on, string $when): void
    {
        $prefix = $o->type === 'birthday' ? 'birthday' : 'wedding';
        $key = "{$prefix}_{$when}";
        if (! Templates::enabled($key)) {
            return;
        }
        $c = $this->couponFor($o, $on);
        $n = $o->years($on);
        if ($c->used_at) {
            // The gift was already used for this year's stay: greeting only.
            $this->sms->send($o->phone, ($prefix === 'wedding' ? 'anniversary' : 'birthday').'_'.$when, $prefix === 'wedding'
                ? "كل عام وأنتما بخير يا {$o->guest_name} في ذكرى زواجكم".($n > 0 ? " الـ{$n}" : '').' 💐 ننتظركم في '.config('hotel.name').'.'
                : "كل عام وأنت بخير يا {$o->guest_name} 🎉 عيد ميلاد سعيد من ".config('hotel.name').'.');

            return;
        }
        $text = Templates::render($key, [
            'الاسم' => $o->guest_name,
            'السنوات' => $prefix === 'wedding' && $n > 0 ? " الـ{$n}" : '',
            'الخصم' => $c->percent,
            'الكود' => $c->code,
            'صلاحية_الكود' => $c->expires_on->format('Y-m-d'),
            'رابط_الحجز' => rtrim((string) config('app.url'), '/').'/booking?coupon='.$c->code,
        ]);
        $event = ($prefix === 'wedding' ? 'anniversary' : 'birthday').'_'.$when;
        $this->sms->send($o->phone, $event, $text);
    }
}
