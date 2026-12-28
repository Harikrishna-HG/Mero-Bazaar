<?php

use App\Http\Middleware\DropArrayQueryParameters;
use App\Http\Middleware\EnsureStoreIsAvailable;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            foreach (['storefront', 'content-public', 'cart', 'checkout', 'account', 'payments'] as $file) {
                $path = __DIR__.'/../routes/'.$file.'.php';
                if (is_file($path)) {
                    Route::middleware('web')->group($path);
                }
            }

            foreach (['admin', 'admin-gateways', 'admin-catalog', 'admin-content', 'admin-sales'] as $file) {
                $path = __DIR__.'/../routes/'.$file.'.php';
                if (is_file($path)) {
                    Route::middleware(['web', 'auth', 'active', 'role:admin'])
                        ->prefix('admin')
                        ->name('admin.')
                        ->group($path);
                }
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
        ]);

        $middleware->appendToGroup('web', [
            DropArrayQueryParameters::class,
            SetLocale::class,
            EnsureUserIsActive::class,
            SecurityHeaders::class,
            EnsureStoreIsAvailable::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
