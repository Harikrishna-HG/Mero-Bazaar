<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()
                ->when($request->filled('q'), fn ($q) => $q->whereAny(['code', 'name'], 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Coupon(['type' => 'percentage', 'per_user_limit' => 1, 'is_active' => true]));
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::create($request->payload());
        log_activity('coupon.created', $coupon, 'Coupon created');

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created.');
    }

    public function edit(Coupon $coupon): View
    {
        return $this->form($coupon);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->payload());
        log_activity('coupon.updated', $coupon, 'Coupon updated');

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon updated.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        if ($coupon->usages()->exists()) {
            return back()->with('error', 'This coupon has been used and is part of past orders. Make it inactive instead.');
        }

        $coupon->delete();
        log_activity('coupon.deleted', null, 'Coupon deleted (#'.$coupon->id.')');

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon deleted.');
    }

    private function form(Coupon $coupon): View
    {
        return view('admin.coupons.form', [
            'coupon' => $coupon,
        ]);
    }

    public function show(Coupon $coupon): View
    {
        return view('admin.coupons.show', [
            'coupon' => $coupon,
            'usages' => $coupon->usages()->with(['user', 'order'])->latest('id')->paginate(20),
        ]);
    }
}
