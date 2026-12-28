<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ProductImageController extends Controller
{
    public function makePrimary(Product $product, ProductImage $image): RedirectResponse
    {
        DB::transaction(function () use ($product, $image): void {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return back()->with('success', 'Main image changed.');
    }

    public function destroy(Product $product, ProductImage $image, ImageUploader $uploader): RedirectResponse
    {
        $image->delete();
        if ($image->is_primary) {
            $product->images()->orderBy('sort_order')->first()?->update(['is_primary' => true]);
        }

        // Past orders show the image that was used at purchase time, so keep the file while one refers to it.
        if (! OrderItem::where('image', $image->path)->exists() && ! ProductImage::where('path', $image->path)->exists()) {
            $uploader->delete($image->path);
        }
        log_activity('product.image_deleted', $product, 'Product image deleted');

        return back()->with('success', 'Image removed.');
    }
}
