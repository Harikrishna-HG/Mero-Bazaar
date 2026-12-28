<?php

namespace Tests\Feature\Payments;

use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

class KhaltiPaymentTest extends PaymentTestCase
{
    private PaymentGateway $gateway;

    private Order $order;

    private PaymentTransaction $payment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = $this->enableGateway('khalti');
        $this->order = $this->unpaidOrder($this->gateway);
        $this->payment = $this->attempt($this->order, $this->gateway, ['pidx' => 'pidx-one']);
    }

    public function test_initiation_sends_paisa_and_redirects_to_khalti(): void
    {
        Http::fake(['dev.khalti.com/api/v2/epayment/initiate/' => Http::response(['pidx' => 'pidx-new', 'payment_url' => 'https://test-pay.khalti.com/?pidx=pidx-new'])]);

        $this->actingAs($this->customer)->post(route('payment.initiate', $this->order->order_number), ['payment_method' => 'khalti'])
            ->assertRedirect('https://test-pay.khalti.com/?pidx=pidx-new');

        Http::assertSent(fn ($request): bool => $request['amount'] === self::AMOUNT && $request->hasHeader('Authorization', 'Key '.self::SECRET));
        $this->assertSame('pidx-new', $this->order->paymentTransactions()->latest('id')->value('pidx'));
    }

    public function test_initiation_refuses_an_unexpected_payment_address(): void
    {
        Http::fake(['dev.khalti.com/*' => Http::response(['pidx' => 'pidx-new', 'payment_url' => 'https://khalti.com.evil.test/pay'])]);

        $this->actingAs($this->customer)->post(route('payment.initiate', $this->order->order_number), ['payment_method' => 'khalti'])
            ->assertRedirect(route('payment.show', $this->order->order_number))->assertSessionHasErrors('payment');
    }

    public function test_completed_lookup_marks_the_order_paid_once(): void
    {
        $this->fakeLookup('Completed');
        $this->actingAs($this->customer);

        $this->get($this->callbackUrl())->assertRedirect(route('payment.success', $this->order->order_number));
        $this->get($this->callbackUrl());

        $this->assertSame('paid', $this->order->fresh()->payment_status);
        $this->assertSame('KTX1', $this->payment->fresh()->gateway_transaction_id);
        Http::assertSentCount(1);
    }

    public static function unpaidLookups(): array
    {
        return [
            'pending' => ['Pending', self::AMOUNT, 200, 'initiated'],
            'user cancelled' => ['User canceled', self::AMOUNT, 400, 'cancelled'],
            'expired' => ['Expired', self::AMOUNT, 400, 'failed'],
            'wrong amount' => ['Completed', 1000, 200, 'failed'],
            'unknown status' => ['Something', self::AMOUNT, 200, 'failed'],
        ];
    }

    #[DataProvider('unpaidLookups')]
    public function test_other_lookup_results_never_pay_the_order(string $status, int $amount, int $httpCode, string $expected): void
    {
        $this->fakeLookup($status, $amount, $httpCode);

        $this->actingAs($this->customer)->get($this->callbackUrl());

        $this->assertUnpaid($this->order);
        $this->assertSame($expected, $this->payment->fresh()->status);
    }

    public function test_callback_cannot_use_a_pidx_from_another_payment(): void
    {
        $otherOrder = $this->unpaidOrder($this->gateway);
        $other = $this->attempt($otherOrder, $this->gateway, ['pidx' => 'pidx-two']);

        $this->actingAs($this->customer)->get(route('payment.khalti.callback', [
            'pidx' => 'pidx-unknown', 'purchase_order_id' => $other->transaction_uuid, 'status' => 'Completed',
        ]));

        $this->assertUnpaid($otherOrder);
        $this->assertSame('pidx-two', $other->fresh()->pidx);
        Http::assertNothingSent();
    }

    public function test_customer_can_recheck_a_pending_payment(): void
    {
        $this->fakeLookup('Completed');

        $this->actingAs($this->customer)->post(route('payment.refresh', $this->order->order_number))
            ->assertRedirect(route('payment.success', $this->order->order_number));

        $this->assertSame('paid', $this->order->fresh()->payment_status);
    }

    private function callbackUrl(): string
    {
        return route('payment.khalti.callback', ['pidx' => 'pidx-one', 'status' => 'Completed', 'total_amount' => self::AMOUNT]);
    }

    private function fakeLookup(string $status, int $amount = self::AMOUNT, int $httpCode = 200): void
    {
        Http::fake(['dev.khalti.com/api/v2/epayment/lookup/' => Http::response([
            'pidx' => 'pidx-one', 'total_amount' => $amount, 'status' => $status, 'transaction_id' => $status === 'Completed' ? 'KTX1' : null, 'fee' => 0, 'refunded' => false,
        ], $httpCode)]);
    }
}
