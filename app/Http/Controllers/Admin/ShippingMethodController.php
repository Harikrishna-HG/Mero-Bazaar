<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShippingMethodRequest;
use App\Models\Order;
use App\Models\ShippingMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShippingMethodController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.shipping-methods.index', [
            'methods' => ShippingMethod::withCount('zones')
                ->when($request->filled('q'), fn ($q) => $q->whereAny(['name', 'code'], 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->orderBy('sort_order')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new ShippingMethod(['estimated_days_min' => 2, 'estimated_days_max' => 5, 'sort_order' => 0, 'is_active' => true]));
    }

    public function store(ShippingMethodRequest $request): RedirectResponse
    {
        $shippingMethod = ShippingMethod::create([...$request->payload(), 'slug' => $request->validated('code')]);
        log_activity('shipping_method.created', $shippingMethod, 'Shipping method created');

        return redirect()->route('admin.shipping-methods.index')->with('success', 'Shipping method created.');
    }

    public function edit(ShippingMethod $shippingMethod): View
    {
        return $this->form($shippingMethod);
    }

    public function update(ShippingMethodRequest $request, ShippingMethod $shippingMethod): RedirectResponse
    {
        $shippingMethod->update([...$request->payload(), 'slug' => $request->validated('code')]);
        log_activity('shipping_method.updated', $shippingMethod, 'Shipping method updated');

        return redirect()->route('admin.shipping-methods.index')->with('success', 'Shipping method updated.');
    }

    public function destroy(ShippingMethod $shippingMethod): RedirectResponse
    {
        if (Order::where('shipping_method_id', $shippingMethod->id)->exists()) {
            return back()->with('error', 'Past orders use this method. Make it inactive instead.');
        }

        $shippingMethod->delete();
        log_activity('shipping_method.deleted', null, 'Shipping method deleted (#'.$shippingMethod->id.')');

        return redirect()->route('admin.shipping-methods.index')->with('success', 'Shipping method deleted.');
    }

    private function form(ShippingMethod $shippingMethod): View
    {
        return view('admin.shipping-methods.form', [
            'shippingMethod' => $shippingMethod,
        ]);
    }
}
