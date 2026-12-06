<?php

namespace App\Providers;

use App\Services\Sms\HttpGateway;
use App\Services\Sms\LogGateway;
use App\Services\Sms\SmsGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, fn () => config('sms.driver') === 'http'
            ? new HttpGateway(config('sms.http'))
            : new LogGateway);
    }

    public function boot(): void
    {
        RateLimiter::for('public-booking', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
