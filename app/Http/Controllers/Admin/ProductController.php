<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    use StoresImages;

    public function index(Request $request): View
    {
        return view('admin.products.index', [
            'products' => Product::with(['category', 'brand', 'images'])
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner
                    ->where('name', 'like', '%'.$request->string('q').'%')
                    ->orWhere('sku', 'like', '%'.$request->string('q').'%')))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
                ->latest('id')->paginate(20)->withQueryString(),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product([
            'status' => 'draft', 'is_active' => true, 'is_new' => true,
            'low_stock_threshold' => settings()->integer('low_stock_threshold', 5),
        ]));
    }

    public function store(ProductRequest $request, InventoryService $inventory): RedirectResponse
    {
        $product = DB::transaction(function () use ($request, $inventory): Product {
            $product = Product::create([...$request->payload(), 'stock_quantity' => 0]);
            if ($request->integer('opening_stock') > 0) {
                $inventory->adjust($product->id, null, $request->integer('opening_stock'), 'restock', 'Opening stock', $request->user()->id);
            }
            $this->attachImages($request, $product);

            return $product;
        });
        log_activity('product.created', $product, 'Product created');

        return redirect()->route('admin.products.show', $product)->with('success', 'Product created.');
    }

    public function show(Product $product): View
    {
        return view('admin.products.show', [
            'product' => $product->load(['category', 'brand', 'images', 'variants']),
            'movements' => $product->inventoryMovements()->with(['variant', 'user', 'order'])->latest('id')->limit(10)->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        return $this->form($product->load('images'));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product): void {
            $product->update($request->payload());
            if ($product->has_variants) {
                $product->syncFromVariants();
            }
            $this->attachImages($request, $product);
        });
        log_activity('product.updated', $product, 'Product updated', ['fields' => array_keys($product->getChanges())]);

        return redirect()->route('admin.products.show', $product)->with('success', 'Product updated.');
    }

    /**
     * Products are archived rather than deleted so that past orders keep their history.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $product->update(['status' => 'archived', 'is_active' => false]);
        log_activity('product.archived', $product, 'Product archived');

        return redirect()->route('admin.products.index')->with('success', 'Product archived. It is no longer visible in the store.');
    }

    private function attachImages(ProductRequest $request, Product $product): void
    {
        $order = (int) $product->images()->max('sort_order');
        $hasPrimary = $product->images()->where('is_primary', true)->exists();

        foreach ($request->file('images', []) as $file) {
            $product->images()->create([
                'path' => $this->storeFile($file, 'products', 'images'),
                'alt_text' => $product->name,
                'sort_order' => ++$order,
                'is_primary' => ! $hasPrimary,
            ]);
            $hasPrimary = true;
        }
    }

    private function form(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
