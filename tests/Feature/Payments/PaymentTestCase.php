<?php

namespace Tests\Feature\Payments;

use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Gateway tests never touch the network: every HTTP call must match a fake or the test fails.
 */
abstract class PaymentTestCase extends TestCase
{
    use RefreshDatabase;

    protected const SECRET = 'unit-test-secret';

    protected const AMOUNT = 150000;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->customer = User::factory()->customer()->create();
    }

    protected function enableGateway(string $code): PaymentGateway
    {
        $gateway = PaymentGateway::factory()->{$code}()->create();
        $gateway->forceFill(['is_enabled' => true, 'is_sandbox' => true, 'merchant_id' => $code === 'esewa' ? 'UNITTEST' : null, 'secret_key' => self::SECRET])->save();

        return $gateway;
    }

    protected function unpaidOrder(PaymentGateway $gateway): Order
    {
        return Order::factory()->for($this->customer)->create([
            'status' => 'pending', 'payment_status' => 'pending', 'paid_at' => null,
            'payment_method' => $gateway->code, 'payment_gateway_id' => $gateway->id,
            'subtotal' => self::AMOUNT, 'discount_amount' => 0, 'shipping_amount' => 0, 'tax_amount' => 0, 'total_amount' => self::AMOUNT,
        ]);
    }

    protected function attempt(Order $order, PaymentGateway $gateway, array $attributes = []): PaymentTransaction
    {
        return PaymentTransaction::create([
            'order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'user_id' => $order->user_id,
            'amount' => $order->total_amount, 'currency' => 'NPR', 'status' => 'initiated',
            'transaction_uuid' => 'MB-TEST-'.$order->id, ...$attributes,
        ]);
    }

    protected function assertUnpaid(Order $order): void
    {
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paid_at);
    }
}
