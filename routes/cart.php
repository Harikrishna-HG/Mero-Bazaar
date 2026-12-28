<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::controller(CartController::class)->prefix('cart')->name('cart.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::delete('/', 'clear')->name('clear');
    Route::post('/coupon', 'applyCoupon')->middleware('throttle:20,1')->name('coupon.apply');
    Route::delete('/coupon', 'removeCoupon')->name('coupon.remove');
    Route::patch('/{item}', 'update')->whereNumber('item')->name('update');
    Route::delete('/{item}', 'destroy')->whereNumber('item')->name('destroy');
});

Route::middleware(['auth', 'active'])->controller(WishlistController::class)->prefix('wishlist')->name('wishlist.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/{product}', 'store')->name('store');
    Route::delete('/{product}', 'destroy')->name('destroy');
    Route::post('/{product}/move-to-cart', 'moveToCart')->name('move-to-cart');
});
