<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderTrackingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->controller(CheckoutController::class)->group(function (): void {
    Route::get('/checkout', 'index')->name('checkout.index');
    Route::get('/checkout/shipping-options', 'shippingOptions')->name('checkout.shipping-options');
    Route::post('/checkout', 'store')->middleware('throttle:checkout-submit')->name('checkout.store');
    Route::get('/orders/{order:order_number}/confirmation', 'confirmation')->name('orders.confirmation');
});

Route::get('/track-order', [OrderTrackingController::class, 'create'])->name('order-tracking');
Route::post('/track-order', [OrderTrackingController::class, 'show'])->middleware('throttle:10,1')->name('order-tracking.show');
