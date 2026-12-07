<?php

namespace App\Providers;

use App\Services\Sms\HttpGateway;
use App\Services\Sms\LogGateway;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsToGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // `php artisan serve` hides the parent's environment from the PHP server it starts;
        // keep the Codespaces variables so links point at the Codespace address, not localhost.
        array_push(ServeCommand::$passthroughVariables, 'CODESPACE_NAME', 'GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN', 'TRUSTED_PROXIES');

        $this->app->bind(SmsGateway::class, fn () => match (config('sms.driver')) {
            'smsto' => new SmsToGateway(config('sms.smsto')),
            'http' => new HttpGateway(config('sms.http')),
            default => new LogGateway,
        });
    }

    public function boot(): void
    {
        if ($codespace = config('app.codespace_url')) {
            URL::forceRootUrl($codespace);
            URL::forceScheme('https');
        }

        RateLimiter::for('public-booking', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
