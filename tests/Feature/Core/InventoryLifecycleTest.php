<?php

namespace Tests\Feature\Core;

use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\StockReservation;
use App\Notifications\LowStockNotification;
use App\Notifications\OutOfStockNotification;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryLifecycleTest extends TestCase
{
    use CoreTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->setUpCore();
        Notification::fake();
    }

    public function test_reserve_for_order_decrements_once_creates_reservation_and_movement(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 20]);
        $order = $this->makeOrder($user, $gateway);
        $this->makeOrderItem($order, $product, 4);

        app(InventoryService::class)->reserveForOrder($order, [
            ['product_id' => $product->id, 'quantity' => 4],
        ]);

        $this->assertSame(16, $product->fresh()->stock_quantity);
        $reservation = StockReservation::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('active', $reservation->status);
        $this->assertSame(4, $reservation->quantity);
        $this->assertTrue($reservation->expires_at->isFuture());

        $order->refresh();
        $this->assertTrue($order->stock_reserved);
        $this->assertNotNull($order->reserved_until);
        $this->assertTrue($order->reserved_until->isFuture());

        $movement = InventoryMovement::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('reservation', $movement->type);
        $this->assertSame(-4, $movement->quantity);
        $this->assertSame(20, $movement->stock_before);
        $this->assertSame(16, $movement->stock_after);
    }

    public function test_oversell_is_blocked_atomically_without_extra_reservation_rows(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 5]);
        $first = $this->makeOrder($user, $gateway);
        $second = $this->makeOrder($user, $gateway);
        $this->makeOrderItem($first, $product, 4);
        $this->makeOrderItem($second, $product, 2);

        app(InventoryService::class)->reserveForOrder($first, [
            ['product_id' => $product->id, 'quantity' => 4],
        ]);
        $this->assertSame(1, $product->fresh()->stock_quantity);

        try {
            app(InventoryService::class)->reserveForOrder($second, [
                ['product_id' => $product->id, 'quantity' => 2],
            ]);
            $this->fail('Expected ValidationException for insufficient stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cart', $e->errors());
        }

        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertSame(1, StockReservation::where('status', 'active')->count());
        $this->assertSame($first->id, StockReservation::where('status', 'active')->firstOrFail()->order_id);
        $this->assertFalse($second->fresh()->stock_reserved);
    }

    public function test_variant_reservation_syncs_parent_aggregate_stock(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['has_variants' => true, 'stock_quantity' => 20]);
        $variantA = $this->makeVariant($product, ['stock_quantity' => 12]);
        $variantB = $this->makeVariant($product, ['stock_quantity' => 8]);
        $order = $this->makeOrder($user, $gateway);
        $this->makeOrderItem($order, $product, 3, $variantA);

        app(InventoryService::class)->reserveForOrder($order, [
            ['product_id' => $product->id, 'product_variant_id' => $variantA->id, 'quantity' => 3],
        ]);

        $this->assertSame(9, $variantA->fresh()->stock_quantity);
        $this->assertSame(8, $variantB->fresh()->stock_quantity);
        $this->assertSame(17, $product->fresh()->stock_quantity, 'Parent aggregate equals active variant sum');
    }

    public function test_variant_ownership_mismatch_changes_nothing(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $productA = $this->makeProduct(['has_variants' => true, 'stock_quantity' => 10]);
        $productB = $this->makeProduct(['has_variants' => true, 'stock_quantity' => 10]);
        $foreignVariant = $this->makeVariant($productB, ['stock_quantity' => 10]);
        $order = $this->makeOrder($user, $gateway);

        try {
            app(InventoryService::class)->reserveForOrder($order, [
                ['product_id' => $productA->id, 'product_variant_id' => $foreignVariant->id, 'quantity' => 2],
            ]);
            $this->fail('Expected ValidationException for foreign variant.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cart', $e->errors());
        }

        $this->assertSame(10, $productA->fresh()->stock_quantity);
        $this->assertSame(10, $foreignVariant->fresh()->stock_quantity);
        $this->assertSame(0, StockReservation::count());
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_convert_for_order_does_not_decrement_stock_twice_and_counts_sale_once(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $order = $this->makeOrder($user, $gateway);
        $this->makeOrderItem($order, $product, 3);
        $inventory = app(InventoryService::class);
        $inventory->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 3]]);
        $this->assertSame(7, $product->fresh()->stock_quantity);

        $this->assertSame(1, $inventory->convertForOrder($order));
        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertSame(3, $product->fresh()->sold_count);
        $this->assertSame('converted', StockReservation::firstOrFail()->status);
        $this->assertFalse($order->fresh()->stock_reserved);
        $this->assertNull($order->fresh()->reserved_until);

        $this->assertSame(0, $inventory->convertForOrder($order->fresh()));
        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertSame(3, $product->fresh()->sold_count, 'Repeated conversion never double-counts sold_count');
    }

    public function test_release_for_order_is_idempotent_and_logs_release_movement(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $order = $this->makeOrder($user, $gateway);
        $this->makeOrderItem($order, $product, 3);
        $inventory = app(InventoryService::class);
        $inventory->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 3]]);
        $this->assertSame(7, $product->fresh()->stock_quantity);

        $this->assertSame(1, $inventory->releaseForOrder($order));
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertSame('released', StockReservation::firstOrFail()->status);
        $this->assertNotNull(StockReservation::firstOrFail()->released_at);
        $this->assertFalse($order->fresh()->stock_reserved);
        $release = InventoryMovement::where('type', 'release')->firstOrFail();
        $this->assertSame(3, $release->quantity);
        $this->assertSame(7, $release->stock_before);
        $this->assertSame(10, $release->stock_after);

        $this->assertSame(0, $inventory->releaseForOrder($order->fresh()));
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertSame(1, InventoryMovement::where('type', 'release')->count());
    }

    public function test_release_for_order_refuses_paid_orders_unless_explicitly_allowed(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $order = $this->makeOrder($user, $gateway, ['payment_status' => 'paid']);
        app(InventoryService::class)->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 2]]);
        $this->assertSame(8, $product->fresh()->stock_quantity);

        $inventory = app(InventoryService::class);
        $this->assertSame(0, $inventory->releaseForOrder($order));
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame('active', StockReservation::firstOrFail()->status);

        $this->assertSame(1, $inventory->releaseForOrder($order, 'released', true));
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_expired_command_cancels_pending_order_and_is_idempotent(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $order = $this->makeOrder($user, $gateway);
        $this->makeOrderItem($order, $product, 2);
        app(InventoryService::class)->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 2]]);
        StockReservation::where('order_id', $order->id)->update(['expires_at' => now()->subMinute()]);
        $this->assertSame(8, $product->fresh()->stock_quantity);

        $this->artisan('inventory:release-expired')->assertExitCode(0);

        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertSame('expired', StockReservation::firstOrFail()->status);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->cancelled_at);

        $this->artisan('inventory:release-expired')->assertExitCode(0);
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertSame(1, InventoryMovement::where('type', 'release')->count());
    }

    public function test_release_expired_leaves_paid_or_non_pending_orders_untouched(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $paidOrder = $this->makeOrder($user, $gateway, ['payment_status' => 'paid']);
        $confirmedOrder = $this->makeOrder($user, $gateway, ['status' => 'confirmed']);
        $inventory = app(InventoryService::class);
        $inventory->reserveForOrder($paidOrder, [['product_id' => $product->id, 'quantity' => 2]]);
        $inventory->reserveForOrder($confirmedOrder, [['product_id' => $product->id, 'quantity' => 3]]);
        StockReservation::whereIn('order_id', [$paidOrder->id, $confirmedOrder->id])
            ->update(['expires_at' => now()->subHour()]);

        $this->assertSame(0, $inventory->releaseExpired());
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame('paid', $paidOrder->fresh()->payment_status);
        $this->assertSame('confirmed', $confirmedOrder->fresh()->status);
        $this->assertSame(2, StockReservation::where('status', 'active')->count());
    }

    public function test_adjust_accepts_signed_deltas_blocks_negative_and_logs_before_after(): void
    {
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $inventory = app(InventoryService::class);

        $this->assertSame(7, $inventory->adjust($product->id, null, -3, 'adjustment', 'Damaged', $admin->id, 'ADJ-1'));
        $movement = InventoryMovement::firstOrFail();
        $this->assertSame(-3, $movement->quantity);
        $this->assertSame(10, $movement->stock_before);
        $this->assertSame(7, $movement->stock_after);
        $this->assertSame('adjustment', $movement->type);

        $this->assertSame(12, $inventory->adjust($product->id, null, 5, 'restock', 'Supplier', $admin->id, 'RESTOCK-1'));

        try {
            $inventory->adjust($product->id, null, -99, 'correction', 'Bad stocktake', $admin->id);
            $this->fail('Expected ValidationException for negative resulting stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }
        $this->assertSame(12, $product->fresh()->stock_quantity);
        $this->assertSame(2, InventoryMovement::count());
    }

    public function test_adjust_with_variant_syncs_parent_aggregate(): void
    {
        $admin = $this->makeUser('admin');
        $product = $this->makeProduct(['has_variants' => true, 'stock_quantity' => 20]);
        $variantA = $this->makeVariant($product, ['stock_quantity' => 12]);
        $this->makeVariant($product, ['stock_quantity' => 8]);

        app(InventoryService::class)->adjust($product->id, $variantA->id, -4, 'correction', 'Audit', $admin->id);

        $this->assertSame(8, $variantA->fresh()->stock_quantity);
        $this->assertSame(16, $product->fresh()->stock_quantity);
    }

    public function test_low_stock_and_out_of_stock_alerts_fire_only_on_threshold_crossing(): void
    {
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['stock_quantity' => 10, 'low_stock_threshold' => 5]);
        $inventory = app(InventoryService::class);

        $inventory->adjust($product->id, null, -4, 'adjustment', 'Sale', $admin->id); // 10 -> 6
        Notification::assertNotSentTo($admin, LowStockNotification::class);
        Notification::assertNotSentTo($admin, OutOfStockNotification::class);

        $inventory->adjust($product->id, null, -1, 'adjustment', 'Sale', $admin->id); // 6 -> 5 (cross low)
        Notification::assertSentToTimes($admin, LowStockNotification::class, 1);

        $inventory->adjust($product->id, null, -1, 'adjustment', 'Sale', $admin->id); // 5 -> 4 (no repeat)
        Notification::assertSentToTimes($admin, LowStockNotification::class, 1);

        $inventory->adjust($product->id, null, -4, 'adjustment', 'Sale', $admin->id); // 4 -> 0 (out)
        Notification::assertSentToTimes($admin, OutOfStockNotification::class, 1);
        $this->assertSame(0, $product->fresh()->stock_quantity);
    }

    public function test_reverse_sale_counts_is_guarded_once_per_order(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('cod');
        $product = $this->makeProduct(['stock_quantity' => 10, 'sold_count' => 0]);
        $order = $this->makeOrder($user, $gateway);
        $this->makeOrderItem($order, $product, 2);
        $inventory = app(InventoryService::class);
        $inventory->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 2]]);
        $inventory->convertForOrder($order);
        $this->assertSame(2, $product->fresh()->sold_count);

        $inventory->reverseSaleCountsIfNeeded($order->fresh(['items']));
        $inventory->reverseSaleCountsIfNeeded($order->fresh(['items']));

        $this->assertSame(0, $product->fresh()->sold_count);
        $this->assertSame(1, Order::whereKey($order->id)->count());
    }
}
