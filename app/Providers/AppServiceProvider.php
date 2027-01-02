<?php

namespace App\Providers;

use App\Services\Sms\HttpGateway;
use App\Services\Sms\LogGateway;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsToGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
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

        $this->app->bind(SmsGateway::class, fn () => \App\Services\Sms\GatewayFactory::make());
    }

    public function boot(): void
    {
        Blade::directive('icon', fn (string $name) => "<?php echo \\App\\Support\\Icon::svg({$name}); ?>");

        if ($codespace = config('app.codespace_url')) {
            URL::forceRootUrl($codespace);
            URL::forceScheme('https');
        }

        // Sign-in: counted per email, so one employee's wrong attempts never lock out the others (the site sits
        // behind Hostinger's CDN, where many visitors can share an address). A clear message, not a bare 429 page.
        RateLimiter::for('login', function (Request $request) {
            $tooMany = fn () => back()->withErrors(['email' => 'محاولات دخول كثيرة. انتظر دقيقة ثم حاول مرة أخرى، وتأكد من البريد وكلمة المرور.'])->onlyInput('email');

            return [
                Limit::perMinute(5)->by('login:'.mb_strtolower(trim((string) $request->input('email'))).'|'.$request->ip())->response($tooMany),
                Limit::perMinute(60)->by('login-ip:'.$request->ip())->response($tooMany),
            ];
        });
        // The same limits for the staff app, which signs in over JSON.
        RateLimiter::for('staff-login', function (Request $request) {
            $tooMany = fn () => response()->json(['message' => 'محاولات دخول كثيرة. انتظر دقيقة ثم حاول مرة أخرى، وتأكد من البريد وكلمة المرور.'], 429);

            return [
                Limit::perMinute(5)->by('login:'.mb_strtolower(trim((string) $request->input('email'))).'|'.$request->ip())->response($tooMany),
                Limit::perMinute(60)->by('login-ip:'.$request->ip())->response($tooMany),
            ];
        });
        // One phone refreshing its open screen; counted per employee, not per hotel network.
        RateLimiter::for('staff-api', fn (Request $request) => Limit::perMinute(120)->by('staff:'.$request->user()?->id));
        RateLimiter::for('public-booking', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        // Reading the menu and polling an order's status is frequent; placing orders is not.
        RateLimiter::for('menu-read', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('menu-order', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
