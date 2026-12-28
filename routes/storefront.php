<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::controller(ShopController::class)->group(function (): void {
    Route::get('/shop', 'index')->name('shop.index');
    Route::get('/search', 'search')->name('search');
    Route::get('/categories', 'categories')->name('categories.index');
    Route::get('/categories/{category:slug}', 'category')->name('categories.show');
    Route::get('/brands', 'brands')->name('brands.index');
    Route::get('/brands/{brand:slug}', 'brand')->name('brands.show');
});

Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
