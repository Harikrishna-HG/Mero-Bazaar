<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockReservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(
        private NotificationService $notifications,
        private CouponService $coupons,
    ) {}

    /**
     * Reserve stock inside a checkout database transaction using atomic conditional
     * updates (safe on SQLite without relying on SELECT ... FOR UPDATE row locks).
     *
     * @param  array<int, array{product_id: int, product_variant_id?: int|null, quantity: int}>  $items
     */
    public function reserveForOrder(Order $order, array $items): void
    {
        $ttlMinutes = max(5, settings()->integer('reservation_ttl_minutes', 30));
        $expiresAt = now()->addMinutes($ttlMinutes);

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $variantId = isset($item['product_variant_id']) ? (int) $item['product_variant_id'] : null;
            $quantity = (int) $item['quantity'];

            if ($quantity < 1) {
                throw ValidationException::withMessages(['cart' => 'Item quantity must be at least 1.']);
            }

            $this->decrementAvailableStock($productId, $variantId, $quantity, $order);

            StockReservation::create([
                'order_id' => $order->id,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'quantity' => $quantity,
                'status' => 'active',
                'expires_at' => $expiresAt,
            ]);
        }

        $order->forceFill([
            'stock_reserved' => true,
            'reserved_until' => $expiresAt,
        ])->save();
    }

    /**
     * Convert active reservations into permanent deductions without decrementing
     * stock_quantity a second time (it was already decremented at reservation time).
     */
    public function convertForOrder(Order $order): int
    {
        return DB::transaction(function () use ($order): int {
            $converted = StockReservation::where('order_id', $order->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'converted',
                    'updated_at' => now(),
                ]);

            Order::whereKey($order->id)->update([
                'stock_reserved' => false,
                'reserved_until' => null,
            ]);
            $order->setAttribute('stock_reserved', false);
            $order->setAttribute('reserved_until', null);

            $this->recordSaleCountsOnce($order);

            return $converted;
        });
    }

    /**
     * Release reservations back to available stock. Converted reservations are included
     * because Cash on Delivery orders convert at checkout and may still be cancelled before
     * dispatch. The atomic status flip ensures concurrent releases cannot double-restore inventory. Never releases paid orders
     * unless explicitly invoked as a completed refund restock.
     */
    public function releaseForOrder(Order $order, string $targetStatus = 'released', bool $allowPaidRestock = false): int
    {
        if (! $allowPaidRestock && in_array($order->payment_status, [PaymentStatus::Paid->value, PaymentStatus::PartiallyRefunded->value], true)) {
            return 0;
        }

        $releasedTotal = 0;

        $reservations = StockReservation::where('order_id', $order->id)
            ->whereIn('status', ['active', 'converted'])
            ->get();

        foreach ($reservations as $reservation) {
            $flipped = StockReservation::whereKey($reservation->id)
                ->where('status', $reservation->status)
                ->update([
                    'status' => $targetStatus,
                    'released_at' => now(),
                    'updated_at' => now(),
                ]);

            if ($flipped !== 1) {
                continue;
            }

            $releasedTotal++;
            $this->incrementStock($reservation->product_id, $reservation->product_variant_id, $reservation->quantity);

            $stockAfter = $this->currentStock($reservation->product_id, $reservation->product_variant_id);
            InventoryMovement::create([
                'product_id' => $reservation->product_id,
                'product_variant_id' => $reservation->product_variant_id,
                'user_id' => auth()->id(),
                'order_id' => $order->id,
                'type' => 'release',
                'quantity' => $reservation->quantity,
                'stock_before' => $stockAfter - $reservation->quantity,
                'stock_after' => $stockAfter,
                'reason' => 'Released reservation for order '.$order->order_number,
                'reference' => $order->order_number,
            ]);

            $this->syncParentAggregate($reservation->product_id);
        }

        if ($order->stock_reserved) {
            Order::whereKey($order->id)->update([
                'stock_reserved' => false,
                'reserved_until' => null,
            ]);
            $order->setAttribute('stock_reserved', false);
            $order->setAttribute('reserved_until', null);
        }

        return $releasedTotal;
    }

    /**
     * Manual admin stock adjustment (restock or stocktake correction) with audit trail.
     * Positive or negative signed delta; resulting stock can never go below zero.
     */
    public function adjust(
        int $productId,
        ?int $variantId,
        int $delta,
        string $type,
        string $reason,
        ?int $userId = null,
        ?string $reference = null,
    ): int {
        if ($delta === 0) {
            throw ValidationException::withMessages(['quantity' => 'Adjustment quantity cannot be zero.']);
        }

        if (! in_array($type, ['restock', 'adjustment', 'return_restock', 'correction'], true)) {
            throw ValidationException::withMessages(['type' => 'Invalid movement type.']);
        }

        return DB::transaction(function () use ($productId, $variantId, $delta, $type, $reason, $userId, $reference): int {
            if ($variantId !== null) {
                $variant = ProductVariant::whereKey($variantId)->where('product_id', $productId)->firstOrFail();
                $before = (int) $variant->stock_quantity;
                $after = $before + $delta;
                if ($after < 0) {
                    throw ValidationException::withMessages(['quantity' => 'Stock cannot become negative.']);
                }

                ProductVariant::whereKey($variantId)->update(['stock_quantity' => $after]);
            } else {
                $product = Product::whereKey($productId)->firstOrFail();
                $before = (int) $product->stock_quantity;
                $after = $before + $delta;
                if ($after < 0) {
                    throw ValidationException::withMessages(['quantity' => 'Stock cannot become negative.']);
                }

                Product::whereKey($productId)->update(['stock_quantity' => $after]);
            }

            InventoryMovement::create([
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'user_id' => $userId ?? auth()->id(),
                'order_id' => null,
                'type' => $type,
                'quantity' => $delta,
                'stock_before' => $before,
                'stock_after' => $after,
                'reason' => $reason,
                'reference' => $reference,
            ]);

            $this->syncParentAggregate($productId);

            $product = Product::find($productId);
            $variant = $variantId ? ProductVariant::find($variantId) : null;
            if ($product) {
                $this->fireStockAlerts($product, $variant, $before, $after);
            }

            return $after;
        });
    }

    /**
     * Release expired unpaid reservations and cancel the associated pending orders.
     * Returns number of expired reservations released.
     */
    public function releaseExpired(int $limit = 500): int
    {
        $expiredOrderIds = StockReservation::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->distinct()
            ->limit($limit)
            ->pluck('order_id');

        $total = 0;
        foreach ($expiredOrderIds as $orderId) {
            $order = Order::with('items')->find($orderId);
            if (! $order || $order->status !== 'pending' || $order->payment_status === PaymentStatus::Paid->value) {
                continue;
            }

            $released = DB::transaction(function () use ($order): ?int {
                // Conditional update: a payment verified in the meantime always wins.
                $cancelled = Order::whereKey($order->id)
                    ->where('status', 'pending')
                    ->where('payment_status', '!=', PaymentStatus::Paid->value)
                    ->update([
                        'status' => 'cancelled',
                        'cancellation_reason' => 'Payment window expired before payment was completed.',
                        'cancelled_at' => now(),
                    ]);

                if ($cancelled !== 1) {
                    return null;
                }

                $released = $this->releaseForOrder($order, 'expired');
                $this->coupons->releaseForOrder($order);

                PaymentTransaction::where('order_id', $order->id)
                    ->whereIn('status', [TransactionStatus::Pending->value, TransactionStatus::Initiated->value])
                    ->update(['status' => TransactionStatus::Cancelled->value, 'failure_reason' => 'Payment window expired.']);

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'user_id' => null,
                    'type' => 'status',
                    'status' => 'cancelled',
                    'previous_status' => 'pending',
                    'note' => 'Automatically cancelled due to expired stock reservation.',
                ]);

                return $released;
            });

            if ($released === null) {
                continue;
            }

            $total += $released;

            $this->notifications->orderCancelled($order->fresh(), 'Payment window expired');
        }

        return $total;
    }

    /**
     * Reverse sold_count if a previously converted (e.g., COD) order is cancelled unpaid
     * and never delivered. Guarded once per order via OrderStatusHistory markers.
     */
    public function reverseSaleCountsIfNeeded(Order $order): void
    {
        $counted = OrderStatusHistory::where('order_id', $order->id)->where('type', 'sale_counted')->exists();
        $reversed = OrderStatusHistory::where('order_id', $order->id)->where('type', 'sale_reversed')->exists();

        if (! $counted || $reversed) {
            return;
        }

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'user_id' => null,
            'type' => 'sale_reversed',
            'status' => (string) $order->status,
            'note' => 'Sales quantity reversed for cancelled unfulfilled order.',
        ]);

        foreach ($order->items as $item) {
            if ($item->product_id) {
                Product::whereKey($item->product_id)
                    ->where('sold_count', '>=', (int) $item->quantity)
                    ->update(['sold_count' => DB::raw('sold_count - '.(int) $item->quantity)]);
            }
        }
    }

    public function availableStock(int $productId, ?int $variantId = null): int
    {
        return $this->currentStock($productId, $variantId);
    }

    private function decrementAvailableStock(int $productId, ?int $variantId, int $quantity, Order $order): void
    {
        if ($variantId !== null) {
            $variant = ProductVariant::whereKey($variantId)->where('product_id', $productId)->first();
            if (! $variant || ! $variant->is_active) {
                throw ValidationException::withMessages(['cart' => 'A selected product variant is unavailable.']);
            }

            $before = (int) $variant->stock_quantity;
            $affected = ProductVariant::whereKey($variantId)
                ->where('is_active', true)
                ->where('stock_quantity', '>=', $quantity)
                ->update(['stock_quantity' => DB::raw('stock_quantity - '.(int) $quantity)]);

            if ($affected !== 1) {
                throw ValidationException::withMessages([
                    'cart' => 'Insufficient stock for '.$variant->product?->name.' ('.$variant->name.'). Only '.$before.' left.',
                ]);
            }

            $after = $before - $quantity;
            $this->logReservationMovement($productId, $variantId, $quantity, $before, $after, $order);
            $this->syncParentAggregate($productId);
            $this->fireStockAlerts($variant->product ?? Product::find($productId), $variant->fresh(), $before, $after);

            return;
        }

        $product = Product::whereKey($productId)->first();
        if (! $product || ! $product->is_active || $product->status !== 'published') {
            throw ValidationException::withMessages(['cart' => 'A product in your cart is no longer available.']);
        }

        $before = (int) $product->stock_quantity;
        $affected = Product::whereKey($productId)
            ->where('is_active', true)
            ->where('status', 'published')
            ->where('stock_quantity', '>=', $quantity)
            ->update(['stock_quantity' => DB::raw('stock_quantity - '.(int) $quantity)]);

        if ($affected !== 1) {
            throw ValidationException::withMessages([
                'cart' => 'Insufficient stock for '.$product->name.'. Only '.$before.' left.',
            ]);
        }

        $after = $before - $quantity;
        $this->logReservationMovement($productId, null, $quantity, $before, $after, $order);
        $this->fireStockAlerts($product->fresh(), null, $before, $after);
    }

    private function logReservationMovement(int $productId, ?int $variantId, int $quantity, int $before, int $after, Order $order): void
    {
        InventoryMovement::create([
            'product_id' => $productId,
            'product_variant_id' => $variantId,
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'type' => 'reservation',
            'quantity' => -$quantity,
            'stock_before' => $before,
            'stock_after' => $after,
            'reason' => 'Reserved for order '.$order->order_number,
            'reference' => $order->order_number,
        ]);
    }

    private function incrementStock(int $productId, ?int $variantId, int $quantity): void
    {
        if ($variantId !== null) {
            ProductVariant::whereKey($variantId)->update([
                'stock_quantity' => DB::raw('stock_quantity + '.(int) $quantity),
            ]);
            $this->syncParentAggregate($productId);
        } else {
            Product::whereKey($productId)->update([
                'stock_quantity' => DB::raw('stock_quantity + '.(int) $quantity),
            ]);
        }
    }

    private function currentStock(int $productId, ?int $variantId): int
    {
        if ($variantId !== null) {
            return (int) (ProductVariant::whereKey($variantId)->value('stock_quantity') ?? 0);
        }

        return (int) (Product::whereKey($productId)->value('stock_quantity') ?? 0);
    }

    private function syncParentAggregate(int $productId): void
    {
        $product = Product::find($productId);
        if ($product && $product->has_variants) {
            $product->syncAggregateStock();
        }
    }

    private function fireStockAlerts(?Product $product, ?ProductVariant $variant, int $before, int $after): void
    {
        if (! $product) {
            return;
        }

        $threshold = $variant ? (int) $variant->low_stock_threshold : (int) $product->low_stock_threshold;

        if ($after <= 0 && $before > 0) {
            $this->notifications->outOfStock($product, $variant);
        } elseif ($after <= $threshold && $before > $threshold) {
            $this->notifications->lowStock($product, $variant);
        }
    }

    private function recordSaleCountsOnce(Order $order): void
    {
        $alreadyRecorded = OrderStatusHistory::where('order_id', $order->id)
            ->where('type', 'sale_counted')
            ->exists();

        if ($alreadyRecorded) {
            return;
        }

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'user_id' => null,
            'type' => 'sale_counted',
            'status' => (string) $order->status,
            'note' => 'Sales quantity recorded once on stock conversion.',
        ]);

        foreach ($order->items as $item) {
            if ($item->product_id) {
                Product::whereKey($item->product_id)->update([
                    'sold_count' => DB::raw('sold_count + '.(int) $item->quantity),
                ]);
            }
        }
    }
}
