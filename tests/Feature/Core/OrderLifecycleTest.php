<?php

namespace Tests\Feature\Core;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\InventoryMovement;
use App\Models\OrderStatusHistory;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Notifications\OrderCancelledNotification;
use App\Notifications\StoreNotification;
use App\Services\CouponService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use CoreTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->setUpCore();
        Notification::fake();
    }

    protected function tearDown(): void
    {
        settings()->forget();
        parent::tearDown();
    }

    public function test_transition_rejects_illegal_jumps_and_records_history(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('admin');
        $order = $this->makeOrder($user, $this->makeGateway('esewa'));

        try {
            app(OrderService::class)->transitionTo($order, OrderStatus::Delivered, $admin, 'Too fast');
            $this->fail('Expected ValidationException for illegal transition.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }
        $this->assertSame('pending', $order->fresh()->status);

        $confirmed = app(OrderService::class)->transitionTo($order, OrderStatus::Confirmed, $admin, 'Verified');
        $this->assertSame('confirmed', $confirmed->status);
        $history = OrderStatusHistory::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('confirmed', $history->status);
        $this->assertSame('pending', $history->previous_status);
        $this->assertSame('Verified', $history->note);
        $this->assertSame($admin->id, $history->user_id);
    }

    public function test_cancelling_unpaid_order_releases_stock_coupon_and_pending_transactions(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('admin');
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $coupon = Coupon::create([
            'code' => 'CANCEL10',
            'type' => 'fixed',
            'value' => 10000,
            'min_order_amount' => 0,
            'usage_limit' => 10,
            'used_count' => 0,
            'is_active' => true,
        ]);
        $order = $this->makeOrder($user, $gateway, ['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);
        $this->makeOrderItem($order, $product, 3);
        $tx = $this->makeTransaction($order, $gateway, ['status' => 'initiated']);

        app(InventoryService::class)->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 3]]);
        app(CouponService::class)->redeem($coupon, $order, 10000);
        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertSame(1, $coupon->fresh()->used_count);

        $cancelled = app(OrderService::class)->transitionTo($order, OrderStatus::Cancelled, $admin, 'Customer request');
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertNotNull($cancelled->cancelled_at);
        $this->assertSame('Customer request', $cancelled->cancellation_reason);
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertSame(0, CouponUsage::where('order_id', $order->id)->count());
        $this->assertSame('cancelled', $tx->fresh()->status);
        Notification::assertSentTo($user, OrderCancelledNotification::class);
    }

    public function test_paid_order_cannot_be_cancelled_directly(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('admin');
        $order = $this->makeOrder($user, $this->makeGateway('esewa'), ['payment_status' => 'paid']);

        $this->expectException(ValidationException::class);
        app(OrderService::class)->transitionTo($order, OrderStatus::Cancelled, $admin);
    }

    public function test_customer_cancel_enforces_ownership_and_payment_rules(): void
    {
        $owner = $this->makeUser();
        $stranger = $this->makeUser();
        $order = $this->makeOrder($owner, $this->makeGateway('cod'));

        try {
            app(OrderService::class)->cancelByCustomer($order, $stranger);
            $this->fail('Expected 403 for non-owner.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame('pending', $order->fresh()->status);

        $paid = $this->makeOrder($owner, $this->makeGateway('esewa'), ['payment_status' => 'paid']);
        try {
            app(OrderService::class)->cancelByCustomer($paid, $owner);
            $this->fail('Expected ValidationException for paid order.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }

        $cancelled = app(OrderService::class)->cancelByCustomer($order, $owner, 'Changed mind');
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame('Changed mind', $cancelled->cancellation_reason);
    }

    public function test_switch_to_cod_cancels_old_attempts_and_converts_reservation(): void
    {
        $user = $this->makeUser();
        $esewa = $this->makeGateway('esewa');
        $cod = $this->makeGateway('cod');
        $product = $this->makeProduct(['stock_quantity' => 10, 'sold_count' => 0]);
        $order = $this->makeOrder($user, $esewa);
        $this->makeOrderItem($order, $product, 2);
        $oldTx = $this->makeTransaction($order, $esewa, ['status' => 'initiated']);
        app(InventoryService::class)->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 2]]);
        $this->assertSame(8, $product->fresh()->stock_quantity);

        $updated = app(OrderService::class)->switchToCod($order, $user);

        $this->assertSame('cod', $updated->payment_method);
        $this->assertSame('confirmed', $updated->status);
        $this->assertSame('cancelled', $oldTx->fresh()->status);
        $this->assertSame(8, $product->fresh()->stock_quantity, 'Reservation converted without double deduction');
        $this->assertSame(2, $product->fresh()->sold_count);
        $this->assertFalse($updated->stock_reserved);
        $this->assertSame(1, $updated->paymentTransactions()->where('status', 'pending')->count());
    }

    public function test_cod_delivery_marks_order_and_transaction_paid(): void
    {
        $user = $this->makeUser();
        $cod = $this->makeGateway('cod');
        $product = $this->makeProduct(['stock_quantity' => 10, 'sold_count' => 0]);
        $order = $this->makeOrder($user, $cod, ['payment_method' => 'cod', 'status' => 'confirmed']);
        $this->makeOrderItem($order, $product, 2);
        app(InventoryService::class)->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 2]]);
        $tx = $this->makeTransaction($order, $cod, ['status' => 'pending']);

        $processing = app(OrderService::class)->transitionTo($order, OrderStatus::Processing);
        $this->assertSame('processing', $processing->status);

        $shipped = app(OrderService::class)->transitionTo($processing, OrderStatus::Shipped);
        $this->assertSame('shipped', $shipped->shipment->status);
        $this->assertNotNull($shipped->shipment->shipped_at);

        $delivered = app(OrderService::class)->transitionTo($shipped, OrderStatus::Delivered);
        $this->assertSame('delivered', $delivered->status);
        $this->assertSame('paid', $delivered->payment_status);
        $this->assertNotNull($delivered->paid_at);
        $this->assertSame('paid', $tx->fresh()->status);
        $this->assertSame('delivered', Shipment::where('order_id', $order->id)->firstOrFail()->status);
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame(2, $product->fresh()->sold_count);
    }

    public function test_mark_cod_collected_is_idempotent_and_rejects_online_orders(): void
    {
        $user = $this->makeUser();
        $cod = $this->makeGateway('cod');
        $esewa = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 10, 'sold_count' => 0]);
        $codOrder = $this->makeOrder($user, $cod, ['payment_method' => 'cod']);
        $this->makeOrderItem($codOrder, $product, 1);
        app(InventoryService::class)->reserveForOrder($codOrder, [['product_id' => $product->id, 'quantity' => 1]]);

        $paid = app(OrderService::class)->markCodCollected($codOrder, $user);
        $this->assertSame('paid', $paid->payment_status);
        $this->assertSame(1, $product->fresh()->sold_count);

        app(OrderService::class)->markCodCollected($paid, $user);
        $this->assertSame(1, $product->fresh()->sold_count, 'Repeated collection never double-counts sales');

        $onlineOrder = $this->makeOrder($user, $esewa);
        $this->expectException(ValidationException::class);
        app(OrderService::class)->markCodCollected($onlineOrder, $user);
    }

    public function test_fulfill_verified_payment_is_idempotent_and_confirms_reserved_stock(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 10, 'sold_count' => 0]);
        $order = $this->makeOrder($user, $gateway);
        $this->makeOrderItem($order, $product, 2);
        $tx = $this->makeTransaction($order, $gateway, ['status' => 'initiated']);
        app(InventoryService::class)->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 2]]);
        $this->assertSame(8, $product->fresh()->stock_quantity);

        $service = app(OrderService::class);
        $this->assertSame('paid', $service->fulfillVerifiedPayment($tx, 'ESWA-REF-1', ['status' => 'COMPLETE']));
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame('paid', $tx->fresh()->status);
        $this->assertSame('ESWA-REF-1', $tx->fresh()->gateway_transaction_id);
        $this->assertSame(8, $product->fresh()->stock_quantity, 'Payment fulfillment converts, no double decrement');
        $this->assertSame(2, $product->fresh()->sold_count);
        $this->assertFalse($order->fresh()->stock_reserved);

        $this->assertSame('already_paid', $service->fulfillVerifiedPayment($tx->fresh(), 'ESWA-REF-2'));
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame(2, $product->fresh()->sold_count);
        $this->assertSame('ESWA-REF-1', $tx->fresh()->gateway_transaction_id);
    }

    public function test_late_payment_on_cancelled_order_flags_for_manual_review_without_restocking(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $gateway = $this->makeGateway('esewa');
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $order = $this->makeOrder($user, $gateway);
        $this->makeOrderItem($order, $product, 3);
        $tx = $this->makeTransaction($order, $gateway, ['status' => 'initiated']);
        app(InventoryService::class)->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 3]]);
        app(OrderService::class)->transitionTo($order, OrderStatus::Cancelled, $admin, 'Expired');
        $this->assertSame(10, $product->fresh()->stock_quantity);

        $outcome = app(OrderService::class)->fulfillVerifiedPayment($tx->fresh(), 'LATE-REF');
        $this->assertSame('late_payment_review', $outcome);
        $this->assertSame('paid', $tx->fresh()->status);
        $this->assertSame('cancelled', $order->fresh()->status, 'Never resurrect cancelled order / oversell stock');
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->id)->where('status', 'late_payment')->count());
        Notification::assertSentTo($admin, StoreNotification::class);
    }

    public function test_duplicate_payment_on_second_transaction_flags_for_review(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('esewa');
        $order = $this->makeOrder($user, $gateway, ['payment_status' => 'paid']);
        $tx = $this->makeTransaction($order, $gateway, ['status' => 'initiated']);

        $this->assertSame('duplicate_payment_review', app(OrderService::class)->fulfillVerifiedPayment($tx, 'DUP-REF'));
        $this->assertSame('paid', $tx->fresh()->status);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->id)->where('status', 'duplicate_payment')->count());
    }

    public function test_return_request_window_ownership_and_review_restock(): void
    {
        $user = $this->makeUser();
        $stranger = $this->makeUser();
        $admin = $this->makeUser('admin');
        $gateway = $this->makeGateway('cod');
        $product = $this->makeProduct(['stock_quantity' => 10, 'sold_count' => 0]);
        $order = $this->makeOrder($user, $gateway, [
            'status' => 'delivered',
            'payment_status' => 'paid',
            'delivered_at' => now()->subDay(),
        ]);
        $item = $this->makeOrderItem($order, $product, 2);
        app(InventoryService::class)->reserveForOrder($order, [['product_id' => $product->id, 'quantity' => 2]]);
        app(InventoryService::class)->convertForOrder($order);
        $this->assertSame(8, $product->fresh()->stock_quantity);

        try {
            app(OrderService::class)->createReturnRequest($order, $stranger, ['reason' => 'Damaged']);
            $this->fail('Expected 403 for non-owner return request.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $return = app(OrderService::class)->createReturnRequest($order, $user, [
            'reason' => 'Damaged',
            'refund_amount' => 99999999,
            'items' => [['order_item_id' => $item->id, 'quantity' => 1]],
        ]);
        $this->assertSame('requested', $return->status);
        $this->assertSame((int) $order->total_amount, $return->refund_amount, 'Refund amount capped at order total');

        $approved = app(OrderService::class)->reviewReturn($return, 'approve', $admin, 'Reviewed');
        $this->assertSame('approved', $approved->status);

        $received = app(OrderService::class)->reviewReturn($approved, 'receive', $admin, 'Item inspected');
        $this->assertSame('received', $received->status);
        $this->assertSame(9, $product->fresh()->stock_quantity, 'Only requested item quantity restocked');
        $this->assertSame(1, InventoryMovement::where('type', 'return_restock')->count());

        try {
            app(OrderService::class)->reviewReturn($received, 'receive', $admin);
            $this->fail('Expected ValidationException for invalid action.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('return', $e->errors());
        }
    }

    public function test_return_request_rejects_expired_window_and_duplicate_active_request(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('cod');
        $expired = $this->makeOrder($user, $gateway, ['status' => 'delivered', 'delivered_at' => now()->subDays(10)]);
        settings()->set('return_window_days', 7, 'integer');
        $this->tearDownSettings();

        try {
            app(OrderService::class)->createReturnRequest($expired, $user, ['reason' => 'Too late']);
            $this->fail('Expected ValidationException for expired window.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }

        $fresh = $this->makeOrder($user, $gateway, ['status' => 'delivered', 'delivered_at' => now()->subDay()]);
        app(OrderService::class)->createReturnRequest($fresh, $user, ['reason' => 'Wrong size']);
        $this->expectException(ValidationException::class);
        app(OrderService::class)->createReturnRequest($fresh, $user, ['reason' => 'Second request']);
    }

    public function test_refunding_received_return_completes_manual_refund_and_transitions_order(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('admin');
        $gateway = $this->makeGateway('cod');
        $order = $this->makeOrder($user, $gateway, [
            'status' => 'delivered',
            'payment_status' => 'paid',
            'delivered_at' => now()->subDay(),
        ]);
        $return = ReturnRequest::create([
            'return_number' => 'RETTEST1',
            'order_id' => $order->id,
            'user_id' => $user->id,
            'status' => 'received',
            'reason' => 'Defective',
            'resolution' => 'refund',
            'refund_amount' => 50000,
        ]);

        $refunded = app(OrderService::class)->reviewReturn($return, 'refund', $admin, 'Portal REF-99');
        $this->assertSame('refunded', $refunded->status);
        $this->assertSame(1, Refund::where('order_id', $order->id)->where('status', 'completed')->count());
        $this->assertSame('returned', $order->fresh()->status);
        $this->assertSame('partially_refunded', $order->fresh()->payment_status);
    }

    private function tearDownSettings(): void
    {
        app(SettingsService::class)->forget();
    }
}
