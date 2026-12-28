<?php

namespace App\Providers;

use App\Models\User;
use App\Services\CartService;
use App\Services\NotificationService;
use App\Services\SettingsService;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
    }

    public function boot(): void
    {
        Gate::define('manage-gateways', fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('manage-admins', fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('view-audit-logs', fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('manage-sensitive-settings', fn (User $user): bool => $user->isSuperAdmin());

        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                try {
                    app(CartService::class)->mergeSessionCartIntoUserCart((int) $event->user->id);
                } catch (Throwable $e) {
                    report($e);
                }
            }
        });

        Event::listen(Registered::class, function (Registered $event): void {
            if ($event->user instanceof User) {
                try {
                    app(NotificationService::class)->welcome($event->user);
                    app(NotificationService::class)->customerRegistered($event->user);
                } catch (Throwable $e) {
                    report($e);
                }
            }
        });

        RateLimiter::for('contact-form', fn ($request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('newsletter', fn ($request) => Limit::perMinute(6)->by($request->ip()));
        RateLimiter::for('checkout-submit', fn ($request) => Limit::perMinute(15)->by((string) ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('payment-actions', fn ($request) => Limit::perMinute(20)->by((string) ($request->user()?->id ?? $request->ip())));
    }
}
