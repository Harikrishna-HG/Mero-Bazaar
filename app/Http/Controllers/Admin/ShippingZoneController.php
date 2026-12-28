<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShippingZoneRequest;
use App\Models\Address;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShippingZoneController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.shipping-zones.index', [
            'zones' => ShippingZone::with('method')
                ->when($request->filled('q'), fn ($q) => $q->whereAny(['name', 'province', 'district'], 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->orderBy('shipping_method_id')->orderBy('province')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new ShippingZone(['is_active' => true]));
    }

    public function store(ShippingZoneRequest $request): RedirectResponse
    {
        $shippingZone = ShippingZone::create($request->payload());
        log_activity('shipping_zone.created', $shippingZone, 'Shipping zone created');

        return redirect()->route('admin.shipping-zones.index')->with('success', 'Shipping zone created.');
    }

    public function edit(ShippingZone $shippingZone): View
    {
        return $this->form($shippingZone);
    }

    public function update(ShippingZoneRequest $request, ShippingZone $shippingZone): RedirectResponse
    {
        $shippingZone->update($request->payload());
        log_activity('shipping_zone.updated', $shippingZone, 'Shipping zone updated');

        return redirect()->route('admin.shipping-zones.index')->with('success', 'Shipping zone updated.');
    }

    public function destroy(ShippingZone $shippingZone): RedirectResponse
    {
        $shippingZone->delete();
        log_activity('shipping_zone.deleted', null, 'Shipping zone deleted (#'.$shippingZone->id.')');

        return redirect()->route('admin.shipping-zones.index')->with('success', 'Shipping zone deleted.');
    }

    private function form(ShippingZone $shippingZone): View
    {
        return view('admin.shipping-zones.form', [
            'shippingZone' => $shippingZone,
            'methods' => ShippingMethod::orderBy('sort_order')->pluck('name', 'id'),
            'provinces' => array_combine(Address::PROVINCES, Address::PROVINCES),
        ]);
    }
}
