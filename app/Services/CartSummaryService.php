<?php

namespace App\Services;

use App\Models\CartItem;
use App\Support\Tax;
use Illuminate\Support\Collection;

/**
 * Server-side cart totals shown on the cart and checkout pages. CheckoutService
 * recalculates everything again when the order is placed.
 */
class CartSummaryService
{
    public const COUPON_SESSION_KEY = 'checkout_coupon';

    public function __construct(
        private CartService $cart,
        private CouponService $coupons,
        private ShippingService $shipping,
    ) {}

    /**
     * @param  Collection<int, CartItem>|null  $items
     * @return array{subtotal: int, coupon_code: ?string, coupon_error: ?string, discount: int, tax: int, total_before_shipping: int}
     */
    public function totals(?Collection $items = null): array
    {
        $items ??= $this->cart->items();
        $subtotal = $this->cart->subtotal($items);
        $code = session(self::COUPON_SESSION_KEY);
        $discount = 0;
        $error = null;

        if ($code && $subtotal > 0) {
            $result = $this->coupons->check($code, auth()->id(), $subtotal);
            $discount = $result['discount'];
            $error = $result['valid'] ? null : $result['message'];
        }

        $taxable = $subtotal - $discount;
        $tax = Tax::on($taxable);

        return [
            'subtotal' => $subtotal,
            'coupon_code' => $code,
            'coupon_error' => $error,
            'discount' => $discount,
            'tax' => $tax,
            'total_before_shipping' => $taxable + $tax,
        ];
    }

    /**
     * Delivery options with display-ready totals for a destination.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function shippingOptions(string $province, ?string $district): Collection
    {
        $totals = $this->totals();

        return $this->shipping
            ->quotesFor($province, $district, $totals['subtotal'] - $totals['discount'])
            ->map(fn (array $quote): array => [
                'id' => $quote['shipping_method_id'],
                'name' => $quote['name'],
                'description' => $quote['description'],
                'estimate' => $quote['estimate_label'],
                'amount' => $quote['amount'],
                'amount_label' => $quote['is_free'] ? 'Free' : money($quote['amount']),
                'total_label' => money($totals['total_before_shipping'] + $quote['amount']),
            ]);
    }
}
