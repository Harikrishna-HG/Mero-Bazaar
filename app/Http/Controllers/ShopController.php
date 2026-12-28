<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Services\ProductCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function __construct(private ProductCatalogService $catalog) {}

    public function index(Request $request): View
    {
        return $this->listing($request, 'Shop all products', 'Genuine products delivered across all seven provinces of Nepal.');
    }

    public function search(Request $request): View
    {
        $term = is_string($request->query('q')) ? trim($request->query('q')) : '';

        return $this->listing($request, $term === '' ? 'Search products' : 'Results for “'.$term.'”');
    }

    public function categories(): View
    {
        return view('shop.categories', [
            'categories' => Category::active()->withCount(['products' => fn ($q) => $q->published()])->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function category(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        return $this->listing($request, $category->name, $category->description, category: $category);
    }

    public function brands(): View
    {
        return view('shop.brands', [
            'brands' => Brand::active()->withCount(['products' => fn ($q) => $q->published()])->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function brand(Request $request, Brand $brand): View
    {
        abort_unless($brand->is_active, 404);

        return $this->listing($request, $brand->name, $brand->description, brand: $brand);
    }

    private function listing(Request $request, string $heading, ?string $intro = null, ?Category $category = null, ?Brand $brand = null): View
    {
        $filters = $request->query();
        if ($category) {
            $filters['category'] = $category->slug;
        }
        if ($brand) {
            $filters['brand'] = $brand->slug;
        }

        return view('shop.index', [
            'products' => $this->catalog->paginate($filters),
            'heading' => $heading,
            'intro' => $intro,
            'category' => $category,
            'brand' => $brand,
            'categories' => Category::active()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']),
            'brands' => Brand::active()->orderBy('name')->get(['id', 'name', 'slug']),
            'sorts' => ProductCatalogService::SORTS,
        ]);
    }
}
