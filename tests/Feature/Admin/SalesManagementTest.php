<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SalesManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->customer = User::factory()->customer()->create();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_cod_order_moves_to_delivered_and_records_the_cash(): void
    {
        PaymentGateway::factory()->cod()->create(['is_enabled' => true]);
        $order = $this->order(['status' => 'confirmed']);

        foreach (['processing', 'shipped', 'delivered'] as $status) {
            $this->patch(route('admin.orders.status', $order), ['status' => $status])->assertSessionHas('success');
        }

        $order->refresh();
        $this->assertSame(['delivered', 'paid'], [$order->status, $order->payment_status]);
        $this->assertSame('delivered', $order->shipment->status);
        $this->assertSame(50000, app(ReportService::class)->netRevenue());
        $this->assertSame(3, $this->customer->notifications()->where('data->category', 'order')->count());
    }

    public function test_illegal_transitions_and_cancelling_without_a_reason_are_rejected(): void
    {
        $order = $this->order(['status' => 'confirmed']);

        $this->patch(route('admin.orders.status', $order), ['status' => 'delivered'])->assertSessionHasErrors('status');
        $this->patch(route('admin.orders.status', $order), ['status' => 'cancelled'])->assertSessionHasErrors('note');

        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_unverified_online_order_cannot_be_dispatched(): void
    {
        $order = $this->order(['status' => 'confirmed', 'payment_method' => 'esewa']);

        $this->patch(route('admin.orders.status', $order), ['status' => 'processing'])->assertSessionHasErrors('status');

        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_shipment_details_reach_the_customer(): void
    {
        $order = $this->order(['status' => 'processing']);

        $this->patch(route('admin.orders.shipment', $order), ['carrier' => 'Upaya', 'tracking_number' => 'UP-77', 'status' => 'packed'])->assertSessionHas('success');
        $this->patch(route('admin.orders.shipment', $order), ['status' => 'delivered'])->assertSessionHasErrors('status');

        $this->actingAs($this->customer)->get(route('account.orders.show', $order))->assertSee('Upaya')->assertSee('UP-77');
    }

    public function test_refunds_are_limited_to_the_money_received(): void
    {
        $order = $this->paidOrder('cod');

        $this->refund($order, ['amount' => '500.01'])->assertSessionHasErrors('amount');
        $this->refund($order, ['amount' => '200'])->assertSessionHas('success');
        $this->assertSame('partially_refunded', $order->fresh()->payment_status);
        $this->refund($order, ['amount' => '400'])->assertSessionHasErrors('amount');
        $this->refund($order, ['amount' => '300'])->assertSessionHas('success');

        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame(0, app(ReportService::class)->netRevenue());
    }

    public function test_unpaid_order_cannot_be_refunded(): void
    {
        $order = $this->order(['status' => 'confirmed']);

        $this->refund($order, ['amount' => '10'])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_submitting_the_same_refund_twice_records_it_once(): void
    {
        $order = $this->paidOrder('cod');
        $token = (string) Str::uuid();

        $this->refund($order, ['amount' => '100', 'request_token' => $token]);
        $this->refund($order, ['amount' => '100', 'request_token' => $token]);

        $this->assertSame(10000, Refund::sole()->amount);
    }

    public function test_refunding_a_duplicate_payment_leaves_the_order_paid(): void
    {
        $order = $this->paidOrder('cod');
        $duplicate = $order->paymentTransactions()->first()->replicate(['transaction_uuid', 'pidx']);
        $duplicate->save();

        $this->refund($order, ['amount' => '500', 'payment_transaction_id' => $duplicate->id])->assertSessionHas('success');

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_khalti_refund_is_sent_once_and_failure_is_reported(): void
    {
        $order = $this->paidOrder('khalti');
        Http::fake(['dev.khalti.com/api/merchant-transaction/*/refund/' => Http::sequence()->push(['detail' => 'Insufficient balance'], 400)->push(['detail' => 'Transaction refund successful.'], 200)]);

        $this->refund($order, ['method' => 'gateway', 'amount' => '500', 'gateway_reference' => ''])->assertSessionHas('error');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->refund($order, ['method' => 'gateway', 'amount' => '500', 'gateway_reference' => ''])->assertSessionHas('success');

        $this->assertSame('refunded', $order->fresh()->payment_status);
        Http::assertSentCount(2);
    }

    public function test_financial_records_have_no_edit_or_delete_routes(): void
    {
        $order = $this->paidOrder('cod');
        $payment = $order->paymentTransactions()->first();

        foreach (['put', 'patch', 'delete'] as $method) {
            $this->{$method}('/admin/payments/'.$payment->id)->assertMethodNotAllowed();
            $this->{$method}('/admin/refunds/1')->assertMethodNotAllowed();
        }
        $this->delete('/admin/orders/'.$order->id)->assertMethodNotAllowed();
    }

    public function test_return_runs_from_approval_to_restock_and_refund(): void
    {
        $order = $this->paidOrder('cod', ['status' => 'delivered', 'delivered_at' => now()]);
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $item = OrderItem::factory()->for($order)->create(['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 50000, 'total_price' => 50000]);
        $return = ReturnRequest::factory()->create(['order_id' => $order->id, 'user_id' => $this->customer->id, 'status' => 'requested', 'resolution' => 'refund', 'refund_amount' => 50000, 'items' => [['order_item_id' => $item->id, 'product_id' => $product->id, 'quantity' => 1]]]);
        $url = route('admin.returns.update', $return);

        $this->patch($url, ['action' => 'refund', 'notes' => 'R1', 'refund_amount' => '500'])->assertSessionHasErrors('return');
        $this->patch($url, ['action' => 'approve'])->assertSessionHas('success');
        $this->patch($url, ['action' => 'receive'])->assertSessionHas('success');
        $this->assertSame(6, $product->fresh()->stock_quantity);
        $this->patch($url, ['action' => 'refund', 'refund_amount' => '500'])->assertSessionHasErrors('notes');
        $this->patch($url, ['action' => 'refund', 'notes' => 'CASH-1', 'refund_amount' => '500'])->assertSessionHas('success');

        $this->assertSame('refunded', $return->fresh()->status);
        $this->assertSame(['returned', 'refunded'], [$order->fresh()->status, $order->fresh()->payment_status]);
    }

    public function test_reports_count_verified_payments_only(): void
    {
        $this->paidOrder('cod');
        $unpaid = $this->order(['status' => 'confirmed', 'total_amount' => 900000]);
        PaymentTransaction::factory()->create(['order_id' => $unpaid->id, 'amount' => 900000, 'status' => 'pending', 'verified_at' => null, 'paid_at' => null]);
        $reports = app(ReportService::class);
        $today = CarbonImmutable::now();

        $this->assertSame(50000, $reports->summary($today->startOfDay(), $today->endOfDay())['net']);
        $this->assertSame(50000, $reports->series($today->subDays(6)->startOfDay(), $today->endOfDay())->last()['revenue']);
        $this->assertCount(7, $reports->series($today->subDays(6)->startOfDay(), $today->endOfDay()));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Rs. 500.00');
        $csv = $this->get(route('admin.reports.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString($today->format('Y-m-d').',2,500.00', $csv);
        $this->get(route('admin.reports.index', ['from' => '2026-05-02', 'to' => '2026-05-01']))->assertSessionHasErrors('to');
    }

    private function order(array $attributes = []): Order
    {
        return Order::factory()->cod()->for($this->customer)->create([
            'status' => 'pending', 'payment_status' => 'pending', 'paid_at' => null,
            'subtotal' => 50000, 'discount_amount' => 0, 'shipping_amount' => 0, 'tax_amount' => 0, 'total_amount' => 50000, ...$attributes,
        ]);
    }

    private function paidOrder(string $code, array $attributes = []): Order
    {
        $gateway = PaymentGateway::factory()->{$code}()->create();
        $gateway->forceFill(['is_enabled' => true, 'is_sandbox' => true, 'secret_key' => $code === 'khalti' ? 'unit-test-secret' : null])->save();
        $order = $this->order(['status' => 'confirmed', 'payment_status' => 'paid', 'payment_method' => $code, 'paid_at' => now(), ...$attributes]);
        PaymentTransaction::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'amount' => 50000, 'status' => 'paid', 'verified_at' => now(), 'paid_at' => now(), 'gateway_transaction_id' => $code === 'khalti' ? 'KTX9' : null]);

        return $order;
    }

    private function refund(Order $order, array $data)
    {
        return $this->post(route('admin.refunds.store', $order), ['request_token' => (string) Str::uuid(), 'reason' => 'Customer request', 'method' => 'cash', 'gateway_reference' => 'CASH-1', ...$data]);
    }
}
