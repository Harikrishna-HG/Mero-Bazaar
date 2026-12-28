<?php

// Loaded with prefix('admin'), name prefix 'admin.', and middleware ['web','auth','active','role:admin'].

use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\VariantController;
use Illuminate\Support\Facades\Route;

Route::resource('products', ProductController::class);
Route::scopeBindings()->group(function (): void {
    Route::patch('/products/{product}/images/{image}', [ProductImageController::class, 'makePrimary'])->name('products.images.primary');
    Route::delete('/products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->name('products.images.destroy');
});
Route::resource('products.variants', VariantController::class)->shallow()->only(['create', 'store', 'edit', 'update', 'destroy'])
    ->names(['create' => 'variants.create', 'store' => 'variants.store', 'edit' => 'variants.edit', 'update' => 'variants.update', 'destroy' => 'variants.destroy']);
Route::get('/variants', [VariantController::class, 'index'])->name('variants.index');

Route::resource('categories', CategoryController::class)->except('show');
Route::resource('brands', BrandController::class)->except('show');

Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
Route::get('/inventory/{product}', [InventoryController::class, 'show'])->name('inventory.show');
Route::post('/inventory/{product}/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');

Route::resource('reviews', ReviewController::class)->only(['index', 'update', 'destroy']);
