<?php

namespace Tests\Feature\Payments;

use App\Models\Order;
use App\Models\PaymentEvent;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

class EsewaPaymentTest extends PaymentTestCase
{
    private PaymentGateway $gateway;

    private Order $order;

    private PaymentTransaction $payment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = $this->enableGateway('esewa');
        $this->order = $this->unpaidOrder($this->gateway);
        $this->payment = $this->attempt($this->order, $this->gateway);
    }

    public function test_initiation_posts_a_correctly_signed_form_without_exposing_the_secret(): void
    {
        $response = $this->actingAs($this->customer)
            ->post(route('payment.initiate', $this->order->order_number), ['payment_method' => 'esewa'])->assertOk();

        $attempt = $this->order->paymentTransactions()->latest('id')->first();
        $signature = base64_encode(hash_hmac('sha256', "total_amount=1500,transaction_uuid={$attempt->transaction_uuid},product_code=UNITTEST", self::SECRET, true));

        $response->assertSee('https://rc-epay.esewa.com.np/api/epay/main/v2/form')->assertSee($signature)->assertDontSee(self::SECRET);
        $this->assertSame('initiated', $attempt->status);
        $this->assertSame('cancelled', $this->payment->fresh()->status, 'The earlier attempt is superseded.');
    }

    public function test_signed_callback_confirmed_by_the_status_api_marks_the_order_paid(): void
    {
        $this->fakeStatus('COMPLETE');

        $this->actingAs($this->customer)->get($this->callbackUrl())->assertRedirect(route('payment.success', $this->order->order_number));

        $this->assertSame('paid', $this->order->fresh()->payment_status);
        $this->assertSame('confirmed', $this->order->fresh()->status);
        $this->assertSame('paid', $this->payment->fresh()->status);
        $this->assertSame('REF123', $this->payment->fresh()->gateway_transaction_id);
        Http::assertSent(fn ($request): bool => $request['transaction_uuid'] === $this->payment->transaction_uuid && $request['total_amount'] === '1500');
    }

    public function test_repeated_callbacks_pay_the_order_only_once(): void
    {
        $this->fakeStatus('COMPLETE');
        $this->actingAs($this->customer);

        $this->get($this->callbackUrl());
        $paidAt = $this->order->fresh()->paid_at;
        $this->travel(5)->minutes();
        $this->get($this->callbackUrl());

        $this->assertEquals($paidAt, $this->order->fresh()->paid_at);
        $this->assertSame(1, $this->order->paymentTransactions()->where('status', 'paid')->count());
        $this->assertSame(1, PaymentEvent::where('event_type', 'payment.paid')->count());
        $this->assertSame(1, $this->customer->notifications()->where('data->category', 'payment')->count());
        Http::assertSentCount(1);
    }

    public function test_replaying_a_callback_does_not_open_the_order_to_a_stranger(): void
    {
        $this->fakeStatus('COMPLETE');
        $this->actingAs($this->customer)->get($this->callbackUrl());

        $stranger = User::factory()->customer()->create();
        $this->flushSession();
        $this->actingAs($stranger)->get($this->callbackUrl());
        $this->actingAs($stranger)->get(route('payment.success', $this->order->order_number))->assertForbidden();
    }

    public function test_success_redirect_without_data_does_not_mark_the_order_paid(): void
    {
        $this->actingAs($this->customer)->get(route('payment.esewa.success', $this->payment->transaction_uuid));

        $this->assertUnpaid($this->order);
        Http::assertNothingSent();
    }

    public static function tamperedCallbacks(): array
    {
        return [
            'wrong secret' => [[], 'another-secret'],
            'wrong amount' => [['total_amount' => '10'], self::SECRET],
            'wrong merchant' => [['product_code' => 'SOMEONE'], self::SECRET],
            'other transaction' => [['transaction_uuid' => 'MB-OTHER'], self::SECRET],
            'amount left out of the signature' => [['signed_field_names' => 'transaction_uuid,product_code'], self::SECRET],
        ];
    }

    #[DataProvider('tamperedCallbacks')]
    public function test_tampered_callbacks_are_rejected(array $changes, string $secret): void
    {
        $this->actingAs($this->customer)->get($this->callbackUrl($changes, $secret));

        $this->assertUnpaid($this->order);
        $this->assertSame('failed', $this->payment->fresh()->status);
        Http::assertNothingSent();
    }

    public static function unconfirmedStatuses(): array
    {
        return [
            'pending' => ['PENDING', []],
            'not found' => ['NOT_FOUND', []],
            'cancelled' => ['CANCELED', []],
            'complete with another amount' => ['COMPLETE', ['total_amount' => 10]],
            'complete for another transaction' => ['COMPLETE', ['transaction_uuid' => 'MB-OTHER']],
            'complete without identifying fields' => ['COMPLETE', ['total_amount' => null]],
        ];
    }

    #[DataProvider('unconfirmedStatuses')]
    public function test_a_valid_signature_is_not_enough_without_status_api_confirmation(string $status, array $changes): void
    {
        $this->fakeStatus($status, $changes);

        $this->actingAs($this->customer)->get($this->callbackUrl());

        $this->assertUnpaid($this->order);
    }

    public function test_an_unreachable_status_api_leaves_the_payment_pending(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->actingAs($this->customer)->get($this->callbackUrl())->assertRedirect(route('payment.pending', $this->order->order_number));

        $this->assertUnpaid($this->order);
        $this->assertSame('initiated', $this->payment->fresh()->status);
    }

    public function test_failure_return_keeps_the_order_payable(): void
    {
        $this->actingAs($this->customer)->get(route('payment.esewa.failure', $this->payment->transaction_uuid));

        $this->assertSame('failed', $this->payment->fresh()->status);
        $this->assertUnpaid($this->order);
        $this->assertSame('pending', $this->order->fresh()->status);
    }

    private function callbackUrl(array $changes = [], string $secret = self::SECRET): string
    {
        $data = [
            'transaction_code' => 'REF123', 'status' => 'COMPLETE', 'total_amount' => '1500',
            'transaction_uuid' => $this->payment->transaction_uuid, 'product_code' => 'UNITTEST',
            'signed_field_names' => 'transaction_code,status,total_amount,transaction_uuid,product_code,signed_field_names',
            ...$changes,
        ];
        $message = collect(explode(',', $data['signed_field_names']))->map(fn (string $field): string => $field.'='.$data[$field])->implode(',');
        $data['signature'] = base64_encode(hash_hmac('sha256', $message, $secret, true));

        return route('payment.esewa.success', $this->payment->transaction_uuid).'?data='.urlencode(base64_encode(json_encode($data)));
    }

    private function fakeStatus(string $status, array $changes = []): void
    {
        Http::fake(['rc.esewa.com.np/*' => Http::response(array_filter([
            'product_code' => 'UNITTEST', 'transaction_uuid' => $this->payment->transaction_uuid,
            'total_amount' => 1500.0, 'status' => $status, 'ref_id' => 'REF123', ...$changes,
        ], fn ($value): bool => $value !== null))]);
    }
}
