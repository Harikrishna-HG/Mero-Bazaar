<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use App\Services\ProductCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        return view('wishlist.index', [
            'products' => $request->user()->wishlistProducts()
                ->with(ProductCatalogService::CARD_RELATIONS)
                ->latest('wishlists.created_at')
                ->paginate(12),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $request->user()->wishlistItems()->firstOrCreate(['product_id' => $product->id]);

        return back()->with('success', $product->name.' was saved to your wishlist.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $request->user()->wishlistItems()->where('product_id', $product->id)->delete();

        return back()->with('success', 'Removed from your wishlist.');
    }

    public function moveToCart(Request $request, Product $product, CartService $cart): RedirectResponse
    {
        abort_unless($request->user()->wishlistItems()->where('product_id', $product->id)->exists(), 404);

        if ($product->has_variants) {
            return redirect()->route('products.show', $product)->with('info', 'Choose an option to add this product to your cart.');
        }

        $cart->addItem($product->id);
        $request->user()->wishlistItems()->where('product_id', $product->id)->delete();

        return back()->with('success', $product->name.' was moved to your cart.');
    }
}
