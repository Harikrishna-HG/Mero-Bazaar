<?php

use App\Models\ActivityLog;
use App\Services\SettingsService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

if (! function_exists('money')) {
    function money(int $paisa, bool $withDecimals = true): string
    {
        $symbol = 'Rs. ';

        return Money::format($paisa, $withDecimals, $symbol);
    }
}

if (! function_exists('money_input')) {
    function money_input(int $paisa): string
    {
        return Money::toInputString($paisa);
    }
}

if (! function_exists('settings')) {
    function settings(): SettingsService
    {
        return app(SettingsService::class);
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingsService::class)->get($key, $default);
    }
}

if (! function_exists('safe_route')) {
    function safe_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        try {
            return route($name, $parameters, $absolute);
        } catch (Throwable) {
            return url('/');
        }
    }
}

if (! function_exists('log_activity')) {
    function log_activity(string $action, ?Model $subject = null, string $description = '', array $properties = []): void
    {
        try {
            ActivityLog::record($action, $subject, $description, $properties);
        } catch (Throwable) {
            // Audit failures must never break customer checkout or payment callbacks.
        }
    }
}
