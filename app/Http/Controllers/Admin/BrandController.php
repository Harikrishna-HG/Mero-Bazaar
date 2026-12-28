<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandController extends Controller
{
    use StoresImages;

    public function index(Request $request): View
    {
        return view('admin.brands.index', [
            'brands' => Brand::withCount('products')
                ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->orderBy('sort_order')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.brands.form', ['brand' => new Brand(['is_active' => true, 'sort_order' => 0])]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $brand = Brand::create([...$request->payload(), 'logo' => $this->storeImage($request, 'logo', 'brands')]);
        log_activity('brand.created', $brand, 'Brand created');

        return redirect()->route('admin.brands.index')->with('success', 'Brand created.');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.form', compact('brand'));
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $brand->update([...$request->payload(), 'logo' => $this->storeImage($request, 'logo', 'brands', $brand->logo)]);
        log_activity('brand.updated', $brand, 'Brand updated');

        return redirect()->route('admin.brands.index')->with('success', 'Brand updated.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->products()->exists()) {
            return back()->with('error', 'This brand still has products. Move them first, or make it inactive.');
        }

        $brand->delete();
        log_activity('brand.deleted', null, 'Brand deleted: '.$brand->name);

        return redirect()->route('admin.brands.index')->with('success', 'Brand deleted.');
    }
}
