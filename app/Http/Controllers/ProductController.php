<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductCatalogService;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Request $request, Product $product, ReviewService $reviews): View
    {
        abort_unless($product->status === 'published' && $product->is_active && $product->category?->is_active, 404);

        $product->load(['images', 'category', 'brand', 'activeVariants']);
        $user = $request->user();

        return view('products.show', [
            'product' => $product,
            'variantOptions' => $product->activeVariants->map(fn ($variant): array => [
                'id' => $variant->id,
                'label' => $variant->name,
                'price' => money((int) $variant->price),
                'compare' => $variant->compare_price > $variant->price ? money((int) $variant->compare_price) : null,
                'stock' => (int) $variant->stock_quantity,
                'sku' => $variant->sku,
            ])->values(),
            'reviews' => $product->approvedReviews()->with('user:id,name')->paginate(5)->fragment('reviews'),
            'ratingBreakdown' => $product->reviews()->approved()->reorder()->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating'),
            'canReview' => $user !== null && $reviews->eligibleOrderItem($user, $product) !== null,
            'inWishlist' => $user !== null && $user->wishlistItems()->where('product_id', $product->id)->exists(),
            'related' => Product::published()->with(ProductCatalogService::CARD_RELATIONS)
                ->where('category_id', $product->category_id)->whereKeyNot($product->id)
                ->orderByDesc('sold_count')->limit(4)->get(),
        ]);
    }
}
