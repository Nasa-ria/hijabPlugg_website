<?php

namespace App\Providers;

use App\Services\CurrencyService;
use App\Support\Security;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per app; it re-reads the visitor's country/currency for each request
        $this->app->singleton(CurrencyService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Storefront prices: @money($ghsAmount) shows the visitor's display currency (GH₵ or $).
        // The amount passed in is always GHS; conversion is for display only.
        Blade::directive('money', fn ($expression) => "<?php echo e(app(\\App\\Services\\CurrencyService::class)->format($expression)); ?>");

        // Order amounts: @orderMoney($amount) inside a view that has $order (uses the order's saved rate)
        Blade::directive('orderMoney', fn ($expression) => "<?php echo e(app(\\App\\Services\\CurrencyService::class)->formatForOrder(\$order, $expression)); ?>");

        // Always Ghana Cedis (admin pages, "you will be charged" lines, emails)
        Blade::directive('ghs', fn ($expression) => "<?php echo e(app(\\App\\Services\\CurrencyService::class)->formatBase($expression)); ?>");

        $this->rateLimits();
        $this->securityLog();

        View::composer(['layouts.app', 'cart.*', 'checkout.*', 'payment.*', 'orders.*', 'products.*', 'components.shop.*'], function ($view) {
            $view->with('displayCurrency', app(CurrencyService::class));
        });
    }

    /**
     * Abuse limits (per visitor IP). Sign-in limits live in the login controllers,
     * so they can show a friendly message on the form.
     */
    private function rateLimits(): void
    {
        // Placing orders: unpaid orders hold stock, so fake orders must not be able to empty the shop
        RateLimiter::for('checkout', fn (Request $request) => [
            Limit::perMinute(3)->by('checkout-min:' . $request->ip()),
            Limit::perDay(15)->by('checkout-day:' . $request->ip()),
        ]);

        // Starting a Paystack payment
        RateLimiter::for('payment', fn (Request $request) => [
            Limit::perMinute(6)->by('payment:' . $request->ip()),
        ]);

        // New accounts
        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute(3)->by('register-min:' . $request->ip()),
            Limit::perDay(20)->by('register-day:' . $request->ip()),
        ]);
    }

    /**
     * Sign-in events go to the security log (see App\Support\Security).
     */
    private function securityLog(): void
    {
        Event::listen(Login::class, fn (Login $e) => Security::log('auth.login', [
            'account' => Security::maskEmail($e->user->email ?? null),
            'role' => $e->user->role ?? null,
        ]));

        Event::listen(Failed::class, fn (Failed $e) => Security::log('auth.failed', [
            'account' => Security::maskEmail($e->credentials['email'] ?? null),
            'known_account' => (bool) $e->user,
        ], 'warning'));

        Event::listen(Lockout::class, fn (Lockout $e) => Security::log('auth.lockout', [
            'account' => Security::maskEmail($e->request->input('email')),
        ], 'warning'));

        Event::listen(Logout::class, fn (Logout $e) => Security::log('auth.logout', [
            'account' => Security::maskEmail($e->user->email ?? null),
        ]));
    }
}
