<?php

// Loaded with prefix('admin'), name prefix 'admin.', and middleware ['web','auth','active','role:admin'].
// Relative URIs and unprefixed names ONLY in this file.

use App\Http\Controllers\Admin\PaymentGatewayController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:super_admin')
    ->controller(PaymentGatewayController::class)
    ->group(function (): void {
        Route::get('/payment-gateways', 'index')->name('payment-gateways.index');
        Route::get('/payment-gateways/{paymentGateway}', 'show')->name('payment-gateways.show');
        Route::get('/payment-gateways/{paymentGateway}/edit', 'edit')->name('payment-gateways.edit');
        Route::put('/payment-gateways/{paymentGateway}', 'update')->name('payment-gateways.update');
        Route::patch('/payment-gateways/{paymentGateway}', 'update')->name('payment-gateways.patch');
    });
