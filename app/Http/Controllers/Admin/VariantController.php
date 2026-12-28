<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VariantRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VariantController extends Controller
{
    use StoresImages;

    public function index(Request $request): View
    {
        return view('admin.variants.index', [
            'variants' => ProductVariant::with('product')
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner
                    ->where('name', 'like', '%'.$request->string('q').'%')
                    ->orWhere('sku', 'like', '%'.$request->string('q').'%')
                    ->orWhereHas('product', fn ($product) => $product->where('name', 'like', '%'.$request->string('q').'%'))))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->orderBy('product_id')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Product $product): View
    {
        return view('admin.variants.form', [
            'product' => $product,
            'variant' => new ProductVariant(['is_active' => true, 'price' => $product->base_price, 'low_stock_threshold' => $product->low_stock_threshold]),
        ]);
    }

    public function store(VariantRequest $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        $variant = DB::transaction(function () use ($request, $product, $inventory): ProductVariant {
            if (! $product->has_variants && $product->stock_quantity > 0) {
                $inventory->adjust($product->id, null, -$product->stock_quantity, 'correction', 'Stock is now tracked per variant', $request->user()->id);
            }
            $variant = $product->variants()->create([
                ...$request->payload(),
                'stock_quantity' => 0,
                'image' => $this->storeImage($request, 'image', 'products'),
            ]);
            // Once a product has variants its own stock is the sum of theirs.
            $product->update(['has_variants' => true]);
            if ($request->integer('opening_stock') > 0) {
                $inventory->adjust($product->id, $variant->id, $request->integer('opening_stock'), 'restock', 'Opening stock', $request->user()->id);
            }
            $product->refresh()->syncFromVariants();

            return $variant;
        });
        log_activity('variant.created', $variant, 'Variant created');

        return redirect()->route('admin.products.show', $product)->with('success', 'Variant added.');
    }

    public function edit(ProductVariant $variant): View
    {
        return view('admin.variants.form', ['variant' => $variant, 'product' => $variant->product]);
    }

    public function update(VariantRequest $request, ProductVariant $variant): RedirectResponse
    {
        DB::transaction(function () use ($request, $variant): void {
            $variant->update([...$request->payload(), 'image' => $this->storeImage($request, 'image', 'products', $variant->image)]);
            $variant->product->syncFromVariants();
        });
        log_activity('variant.updated', $variant, 'Variant updated', ['fields' => array_keys($variant->getChanges())]);

        return redirect()->route('admin.products.show', $variant->product)->with('success', 'Variant updated.');
    }

    public function destroy(ProductVariant $variant): RedirectResponse
    {
        $product = $variant->product;
        $hasHistory = $variant->orderItems()->exists() || $variant->stock_quantity > 0;

        DB::transaction(function () use ($variant, $product, $hasHistory): void {
            $hasHistory ? $variant->update(['is_active' => false]) : $variant->delete();
            $product->syncFromVariants();
        });
        log_activity($hasHistory ? 'variant.deactivated' : 'variant.deleted', $product, 'Variant removed from sale: '.$variant->name);

        return redirect()->route('admin.products.show', $product)->with('success', $hasHistory
            ? 'The variant has stock or past orders, so it was made inactive instead of deleted.'
            : 'Variant deleted.');
    }
}
