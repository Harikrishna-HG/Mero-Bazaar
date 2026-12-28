<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InventoryAdjustmentRequest;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search', $request->string('q')->toString())->toString();

        return view('admin.inventory.index', [
            'products' => Product::with('variants')
                ->where('status', '!=', 'archived')
                ->when($search !== '', fn ($q) => $q->where(fn ($inner) => $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhereHas('variants', fn ($variant) => $variant->where('sku', 'like', "%{$search}%"))))
                ->when($request->input('status') === 'low', fn ($q) => $q->lowStock())
                ->when($request->input('status') === 'out', fn ($q) => $q->where('stock_quantity', '<=', 0))
                ->orderBy('stock_quantity')->orderBy('name')->paginate(20)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(Product $product): View
    {
        return view('admin.inventory.show', [
            'product' => $product->load('variants'),
            'movements' => $product->inventoryMovements()->with(['variant', 'user', 'order'])->latest('id')->paginate(20),
        ]);
    }

    public function movements(Request $request): View
    {
        return view('admin.inventory.movements', [
            'movements' => InventoryMovement::with(['product', 'variant', 'user', 'order'])
                ->when($request->filled('q'), fn ($q) => $q->whereHas('product', fn ($product) => $product
                    ->where('name', 'like', '%'.$request->string('q').'%')->orWhere('sku', 'like', '%'.$request->string('q').'%')))
                ->when($request->filled('status'), fn ($q) => $q->where('type', $request->string('status')))
                ->latest('id')->paginate(30)->withQueryString(),
            'types' => InventoryMovement::distinct()->orderBy('type')->pluck('type'),
        ]);
    }

    public function adjust(InventoryAdjustmentRequest $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        $data = $request->payload();
        if ($product->has_variants && empty($data['product_variant_id'])) {
            throw ValidationException::withMessages(['product_variant_id' => 'Choose which variant to adjust.']);
        }

        $after = $inventory->adjust(
            $product->id,
            isset($data['product_variant_id']) ? (int) $data['product_variant_id'] : null,
            (int) $data['quantity'], $data['type'], $data['reason'], $request->user()->id, $data['reference'] ?? null,
        );
        log_activity('inventory.adjusted', $product, 'Stock adjusted', ['quantity' => (int) $data['quantity'], 'stock_after' => $after]);

        return back()->with('success', "Stock updated. There are now {$after} units.");
    }
}
