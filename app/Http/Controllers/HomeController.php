<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Services\Payments\PaymentManager;
use App\Services\ProductCatalogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(PaymentManager $payments): View
    {
        $products = fn (): Builder => Product::published()->with(ProductCatalogService::CARD_RELATIONS)->limit(8);
        $banners = Banner::active()->orderBy('sort_order')->get();

        return view('home.index', [
            'heroBanners' => $banners->where('placement', 'hero')->values(),
            'promoBanners' => $banners->where('placement', '!=', 'hero')->take(2)->values(),
            'categories' => Category::active()->featured()->withCount(['products' => fn (Builder $q) => $q->published()])->orderBy('sort_order')->limit(10)->get(),
            'featured' => $products()->featured()->latest()->get(),
            'newArrivals' => $products()->latest()->orderByDesc('id')->get(),
            'bestSellers' => $products()->orderByDesc('is_best_seller')->orderByDesc('sold_count')->get(),
            'offers' => $products()->whereColumn('compare_price', '>', 'base_price')->orderByRaw('(compare_price - base_price) * 1.0 / compare_price desc')->get(),
            'paymentNames' => $payments->availableGateways()->pluck('name'),
            'brands' => Brand::active()->orderByDesc('is_featured')->orderBy('sort_order')->limit(8)->get(),
            'testimonials' => Review::approved()->with(['user', 'product'])->where('rating', '>=', 4)->latest('approved_at')->limit(3)->get(),
        ]);
    }
}
