<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::controller(PaymentController::class)->group(function (): void {
    // Specific static prefixes MUST come before /payment/{orderNumber}.
    Route::get('/payment/esewa/success/{transaction}', 'esewaSuccess')
        ->where('transaction', '[A-Za-z0-9-]+')
        ->name('payment.esewa.success');

    Route::get('/payment/esewa/failure/{transaction}', 'esewaFailure')
        ->where('transaction', '[A-Za-z0-9-]+')
        ->name('payment.esewa.failure');

    Route::get('/payment/khalti/callback', 'khaltiCallback')
        ->name('payment.khalti.callback');

    Route::get('/payment/success/{orderNumber}', 'success')
        ->name('payment.success');

    Route::get('/payment/failure/{orderNumber}', 'failure')
        ->name('payment.failure');

    Route::get('/payment/pending/{orderNumber}', 'pending')
        ->name('payment.pending');

    Route::post('/payment/{transaction}/cancel', 'cancel')
        ->middleware('throttle:payment-actions')
        ->name('payment.cancel');

    Route::post('/payment/{orderNumber}/initiate', 'initiate')
        ->middleware('throttle:payment-actions')
        ->name('payment.initiate');

    Route::post('/payment/{orderNumber}/refresh', 'refresh')
        ->middleware('throttle:payment-actions')
        ->name('payment.refresh');

    Route::get('/payment/{orderNumber}', 'show')
        ->where('orderNumber', '(?!esewa|khalti|success|failure|pending)[A-Za-z0-9-]+')
        ->name('payment.show');
});
