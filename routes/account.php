<?php

use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\ReturnController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Customer\SessionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('account')->name('account.')->group(function (): void {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order:order_number}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('/orders/{order:order_number}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('/orders/{order:order_number}/return', [ReturnController::class, 'create'])->name('returns.create');
        Route::post('/orders/{order:order_number}/return', [ReturnController::class, 'store'])->name('returns.store');

        Route::get('/returns', [ReturnController::class, 'index'])->name('returns.index');
        Route::get('/returns/{return}', [ReturnController::class, 'show'])->name('returns.show');

        Route::resource('addresses', AddressController::class)->except('show');

        Route::post('/reviews/{product}', [ReviewController::class, 'store'])->middleware('throttle:10,1')->name('reviews.store');
        Route::resource('reviews', ReviewController::class)->only(['index', 'edit', 'update', 'destroy']);

        Route::get('/sessions', [SessionController::class, 'index'])->name('sessions.index');
        Route::delete('/sessions', [SessionController::class, 'destroyOthers'])->middleware('throttle:6,1')->name('sessions.destroy-others');
    });
});
