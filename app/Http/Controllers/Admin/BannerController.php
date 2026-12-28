<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannerController extends Controller
{
    use StoresImages;

    public function index(Request $request): View
    {
        return view('admin.banners.index', [
            'banners' => Banner::query()
                ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->orderBy('placement')->orderBy('sort_order')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Banner(['placement' => 'hero', 'sort_order' => 0, 'is_active' => true]));
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $banner = Banner::create([
            ...$request->payload(),
            'image' => $this->storeImage($request, 'image', 'banners'),
            'mobile_image' => $this->storeImage($request, 'mobile_image', 'banners'),
        ]);
        log_activity('banner.created', $banner, 'Banner created');

        return redirect()->route('admin.banners.index')->with('success', 'Banner created.');
    }

    public function edit(Banner $banner): View
    {
        return $this->form($banner);
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $banner->update([
            ...$request->payload(),
            'image' => $this->storeImage($request, 'image', 'banners', $banner->image),
            'mobile_image' => $this->storeImage($request, 'mobile_image', 'banners', $banner->mobile_image),
        ]);
        log_activity('banner.updated', $banner, 'Banner updated');

        return redirect()->route('admin.banners.index')->with('success', 'Banner updated.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $banner->delete();
        log_activity('banner.deleted', null, 'Banner deleted (#'.$banner->id.')');

        return redirect()->route('admin.banners.index')->with('success', 'Banner deleted.');
    }

    private function form(Banner $banner): View
    {
        return view('admin.banners.form', [
            'banner' => $banner,
        ]);
    }
}
