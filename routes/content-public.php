<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::controller(PageController::class)->group(function (): void {
    Route::get('/about', 'show')->defaults('slug', 'about-us')->name('about');
    Route::get('/privacy-policy', 'show')->defaults('slug', 'privacy-policy')->name('privacy');
    Route::get('/terms-and-conditions', 'show')->defaults('slug', 'terms-and-conditions')->name('terms');
    Route::get('/shipping-policy', 'show')->defaults('slug', 'shipping-policy')->name('shipping-policy');
    Route::get('/return-policy', 'show')->defaults('slug', 'return-refund-policy')->name('return-policy');
    Route::get('/faq', 'faq')->name('faq');
    Route::get('/pages/{slug}', 'show')->name('pages.show');
});

Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact-form')->name('contact.store');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

Route::post('/newsletter', [NewsletterController::class, 'subscribe'])->middleware('throttle:newsletter')->name('newsletter.subscribe');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'confirmUnsubscribe'])->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe.confirm');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
