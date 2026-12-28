<?php

// Loaded with prefix('admin'), name prefix 'admin.', and middleware ['web','auth','active','role:admin'].

use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\ReturnController;
use Illuminate\Support\Facades\Route;

Route::controller(OrderController::class)->prefix('orders')->name('orders.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('/{order}', 'show')->name('show');
    Route::patch('/{order}/status', 'updateStatus')->name('status');
    Route::patch('/{order}/shipment', 'updateShipment')->name('shipment');
    Route::patch('/{order}/notes', 'updateNotes')->name('notes');
    Route::post('/{order}/collect-cash', 'collectCash')->name('collect-cash');
    Route::post('/{order}/switch-to-cod', 'switchToCod')->name('switch-to-cod');
    Route::get('/{order}/invoice', 'invoice')->name('invoice');
});

Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
Route::post('/payments/{payment}/refresh', [PaymentController::class, 'refresh'])->middleware('throttle:10,1')->name('payments.refresh');

Route::get('/returns', [ReturnController::class, 'index'])->name('returns.index');
Route::get('/returns/{return}', [ReturnController::class, 'show'])->name('returns.show');
Route::patch('/returns/{return}', [ReturnController::class, 'update'])->name('returns.update');

Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
Route::get('/refunds/{refund}', [RefundController::class, 'show'])->name('refunds.show');
Route::get('/orders/{order}/refunds/create', [RefundController::class, 'create'])->name('refunds.create');
Route::post('/orders/{order}/refunds', [RefundController::class, 'store'])->name('refunds.store');
