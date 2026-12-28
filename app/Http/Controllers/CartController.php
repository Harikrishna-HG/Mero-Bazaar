<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\CartSummaryService;
use App\Services\CouponService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $cart, private CartSummaryService $summary) {}

    public function index(Request $request): View
    {
        $items = $this->cart->items();
        $address = $request->user()?->defaultAddress();

        return view('cart.index', [
            'items' => $items,
            'totals' => $this->summary->totals($items),
            'address' => $address,
            'shippingEstimate' => $address && $items->isNotEmpty()
                ? $this->summary->shippingOptions($address->province, $address->district)->first()
                : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'buy_now' => ['nullable', 'boolean'],
        ]);

        $item = $this->cart->addItem(
            (int) $data['product_id'],
            isset($data['variant_id']) ? (int) $data['variant_id'] : null,
            (int) ($data['quantity'] ?? 1),
        );

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.index');
        }

        return back()->with('success', $item->product->name.' was added to your cart.');
    }

    public function update(Request $request, int $item): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        $this->cart->updateQuantity($item, (int) $data['quantity']);

        return back()->with('success', 'Cart updated.');
    }

    public function destroy(int $item): RedirectResponse
    {
        $this->cart->removeItem($item);

        return back()->with('success', 'Item removed from your cart.');
    }

    public function clear(): RedirectResponse
    {
        $this->cart->clear();
        session()->forget(CartSummaryService::COUPON_SESSION_KEY);

        return redirect()->route('cart.index')->with('success', 'Your cart is now empty.');
    }

    public function applyCoupon(Request $request, CouponService $coupons): RedirectResponse
    {
        $data = $request->validate(['coupon_code' => ['required', 'string', 'max:50']]);
        $result = $coupons->check($data['coupon_code'], $request->user()?->id, $this->cart->subtotal($this->cart->items()));

        if (! $result['valid']) {
            return back()->withErrors(['coupon_code' => $result['message']])->withInput();
        }

        session([CartSummaryService::COUPON_SESSION_KEY => $result['coupon']->code]);

        return back()->with('success', $result['message']);
    }

    public function removeCoupon(): RedirectResponse
    {
        session()->forget(CartSummaryService::COUPON_SESSION_KEY);

        return back()->with('success', 'Coupon removed.');
    }
}
