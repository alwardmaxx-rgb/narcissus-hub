<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Occasion;
use App\Models\Setting;
use App\Services\Sms\SmsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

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
                $this->sms->send($occasion->phone, 'anniversary_before', $this->beforeText($occasion, $next, $this->couponFor($occasion, $next)));
                $occasion->update(['reminded_before_year' => $next->year]);
                $sent['before']++;
            } elseif ($next->equalTo($today) && $occasion->reminded_day_year !== $next->year) {
                $this->sms->send($occasion->phone, 'anniversary_day', $this->dayText($occasion, $next, $this->couponFor($occasion, $next)));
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
            'code' => $this->newCode(),
            'occasion_id' => $occasion->id,
            'phone' => $occasion->phone,
            'percent' => max(1, min(90, (int) Setting::get('anniversary_percent'))),
            'expires_on' => $on->addDays(max(1, (int) Setting::get('coupon_days'))),
        ]);
    }

    private function beforeText(Occasion $o, CarbonImmutable $on, Coupon $c): string
    {
        $n = $o->years($on);
        $which = $n > 0 ? " الـ{$n}" : '';

        return "{$o->guest_name}، غداً ذكرى زواجكم{$which}! يسعد ".config('hotel.name')." أن يهديكم خصم {$c->percent}% "
            ."لإقامة تليق بالمناسبة. كود الخصم: {$c->code} صالح حتى {$c->expires_on->format('Y-m-d')}. احجز: ".$this->link($c);
    }

    private function dayText(Occasion $o, CarbonImmutable $on, Coupon $c): string
    {
        $n = $o->years($on);
        $which = $n > 0 ? " الـ{$n}" : '';
        if ($c->used_at) {
            return "كل عام وأنتما بخير يا {$o->guest_name} في ذكرى زواجكم{$which} 💐 ننتظركم في ".config('hotel.name').'.';
        }

        return "كل عام وأنتما بخير يا {$o->guest_name} في ذكرى زواجكم{$which} 💐 هديتكم من ".config('hotel.name')
            .": خصم {$c->percent}% بالكود {$c->code}. احجز: ".$this->link($c);
    }

    private function link(Coupon $c): string
    {
        return rtrim((string) config('app.url'), '/').'/booking?coupon='.$c->code;
    }

    private function newCode(): string
    {
        do {
            $code = 'NR'.strtoupper(Str::random(6));
            $code = strtr($code, ['0' => '7', 'O' => 'K', 'I' => 'M', 'L' => 'P', '1' => '9']);
        } while (Coupon::where('code', $code)->exists());

        return $code;
    }
}
