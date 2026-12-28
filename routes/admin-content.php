<?php

// Loaded with prefix('admin'), name prefix 'admin.', and middleware ['web','auth','active','role:admin'].

use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BlogCategoryController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ShippingMethodController;
use App\Http\Controllers\Admin\ShippingZoneController;
use Illuminate\Support\Facades\Route;

Route::resource('coupons', CouponController::class);
Route::resource('banners', BannerController::class)->except('show');
Route::resource('pages', PageController::class)->except('show');
Route::resource('faqs', FaqController::class)->except('show');
Route::resource('blog-posts', BlogPostController::class)->except('show');
Route::resource('blog-categories', BlogCategoryController::class)->except('show');
Route::resource('shipping-methods', ShippingMethodController::class)->except('show');
Route::resource('shipping-zones', ShippingZoneController::class)->except('show');
