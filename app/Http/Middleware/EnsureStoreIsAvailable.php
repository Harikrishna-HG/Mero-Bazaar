<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStoreIsAvailable
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isAdmin()) {
            return $next($request);
        }

        $settings = app(SettingsService::class);
        if (
            $settings->boolean('store_maintenance_mode', false)
            && ! $request->is('admin*')
            && ! $request->is('up', 'login', 'logout')
            && ! $request->is('payment/esewa/*')
            && ! $request->is('payment/khalti/*')
        ) {
            return response()->view('errors.store-maintenance', [
                'storeName' => $settings->get('store_name', 'Mero Bazaar'),
            ], 503);
        }

        return $next($request);
    }
}
