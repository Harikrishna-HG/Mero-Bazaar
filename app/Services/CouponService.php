<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CouponService
{
    /**
     * @return array{valid: bool, coupon: ?Coupon, discount: int, message: string}
     */
    public function check(string $code, ?int $userId, int $subtotalPaisa): array
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return ['valid' => false, 'coupon' => null, 'discount' => 0, 'message' => 'Please enter a coupon code.'];
        }

        $coupon = Coupon::where('code', $normalized)->first();
        if (! $coupon || ! $coupon->is_active) {
            return ['valid' => false, 'coupon' => null, 'discount' => 0, 'message' => 'This coupon code is invalid or inactive.'];
        }

        if (! $coupon->isWithinSchedule()) {
            return ['valid' => false, 'coupon' => $coupon, 'discount' => 0, 'message' => 'This coupon is not currently active.'];
        }

        if ($subtotalPaisa < (int) $coupon->min_order_amount) {
            return [
                'valid' => false,
                'coupon' => $coupon,
                'discount' => 0,
                'message' => 'Minimum order amount of '.money((int) $coupon->min_order_amount).' is required for this coupon.',
            ];
        }

        if (! $coupon->hasRemainingUsage()) {
            return ['valid' => false, 'coupon' => $coupon, 'discount' => 0, 'message' => 'This coupon has reached its usage limit.'];
        }

        if ($coupon->per_user_limit !== null && (int) $coupon->per_user_limit > 0) {
            if (! $userId) {
                return ['valid' => false, 'coupon' => $coupon, 'discount' => 0, 'message' => 'Please log in to use this coupon.'];
            }

            $userUses = CouponUsage::where('coupon_id', $coupon->id)
                ->where('user_id', $userId)
                ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))
                ->count();

            if ($userUses >= (int) $coupon->per_user_limit) {
                return ['valid' => false, 'coupon' => $coupon, 'discount' => 0, 'message' => 'You have already used this coupon the maximum number of times.'];
            }
        }

        $discount = $coupon->discountFor($subtotalPaisa);
        if ($discount <= 0) {
            return ['valid' => false, 'coupon' => $coupon, 'discount' => 0, 'message' => 'Coupon discount cannot be applied to this cart.'];
        }

        return [
            'valid' => true,
            'coupon' => $coupon,
            'discount' => $discount,
            'message' => 'Coupon applied! You save '.money($discount).'.',
        ];
    }

    public function redeem(Coupon $coupon, Order $order, int $discountPaisa): void
    {
        $already = CouponUsage::where('coupon_id', $coupon->id)->where('order_id', $order->id)->exists();
        if ($already) {
            return;
        }

        if ($coupon->usage_limit !== null) {
            $affected = Coupon::whereKey($coupon->id)
                ->where('used_count', '<', (int) $coupon->usage_limit)
                ->increment('used_count');

            if ($affected !== 1) {
                throw ValidationException::withMessages(['coupon_code' => 'This coupon has just reached its usage limit.']);
            }
        } else {
            Coupon::whereKey($coupon->id)->increment('used_count');
        }

        CouponUsage::create([
            'coupon_id' => $coupon->id,
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'discount_amount' => $discountPaisa,
        ]);
    }

    public function releaseForOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $usages = CouponUsage::where('order_id', $order->id)->get();
            foreach ($usages as $usage) {
                $deleted = CouponUsage::whereKey($usage->id)->delete();
                if ($deleted) {
                    Coupon::whereKey($usage->coupon_id)
                        ->where('used_count', '>', 0)
                        ->decrement('used_count');
                }
            }
        });
    }
}
