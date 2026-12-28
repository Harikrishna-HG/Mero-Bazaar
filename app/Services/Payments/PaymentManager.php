<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Order;
use App\Models\PaymentEvent;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Services\NotificationService;
use App\Services\OrderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class PaymentManager
{
    public function __construct(
        private OrderService $orders,
        private NotificationService $notifications,
    ) {}

    public function gateway(string $code): PaymentGatewayInterface
    {
        return match (strtolower($code)) {
            'esewa' => app(EsewaGateway::class),
            'khalti' => app(KhaltiGateway::class),
            'cod' => app(CashOnDeliveryGateway::class),
            default => throw new InvalidArgumentException("Unsupported payment gateway: {$code}"),
        };
    }

    /**
     * Enabled and properly configured gateways, ordered for checkout display.
     *
     * @return Collection<int, PaymentGateway>
     */
    public function availableGateways(): Collection
    {
        try {
            return PaymentGateway::enabled()->ordered()->get()
                ->filter(fn (PaymentGateway $g) => $this->gateway($g->code)->validateConfig($g) === [])
                ->values();
        } catch (Throwable) {
            return collect();
        }
    }

    public function isAvailable(string $code): bool
    {
        try {
            $gateway = PaymentGateway::where('code', $code)->where('is_enabled', true)->first();
            if (! $gateway) {
                return false;
            }

            return $this->gateway($code)->validateConfig($gateway) === [];
        } catch (Throwable) {
            return false;
        }
    }

    public function defaultGatewayCode(): ?string
    {
        $gateways = $this->availableGateways();
        $default = $gateways->firstWhere('is_default', true);

        return $default?->code ?? $gateways->first()?->code;
    }

    /**
     * Initiate an online payment attempt for a payment transaction.
     */
    public function initiate(PaymentTransaction $transaction): PaymentInitiationResult
    {
        $transaction->loadMissing(['order', 'gateway']);
        $order = $transaction->order;
        $gatewayModel = $transaction->gateway;

        if (! $order || ! $gatewayModel) {
            return PaymentInitiationResult::failure('Payment transaction is missing order or gateway configuration.');
        }

        if ($order->isPaid()) {
            return PaymentInitiationResult::failure('This order has already been paid. Please do not pay again.');
        }

        if ($order->status === 'cancelled') {
            return PaymentInitiationResult::failure('This order has been cancelled. Please place a new order.');
        }

        $driver = $this->gateway((string) $gatewayModel->code);
        $configErrors = $gatewayModel->is_enabled ? $driver->validateConfig($gatewayModel) : ['Gateway is disabled.'];
        if ($configErrors !== []) {
            return PaymentInitiationResult::failure('This payment method is currently unavailable: '.implode(' ', $configErrors));
        }

        if (! $transaction->transaction_uuid) {
            $transaction->forceFill([
                'transaction_uuid' => 'MB-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(4))).'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 4)),
            ])->save();
        }

        $result = $driver->initiate($transaction->fresh(['order']), $gatewayModel);

        if ($result->success) {
            $updates = [
                'response_payload' => $result->rawResponse,
            ];
            if ($gatewayModel->code !== 'cod') {
                $updates['status'] = TransactionStatus::Initiated->value;
                $updates['failure_reason'] = null;
            }
            if ($result->paymentUrl !== null) {
                $updates['payment_url'] = $result->paymentUrl;
            }
            if ($result->pidx !== null) {
                $updates['pidx'] = $result->pidx;
            }
            if ($result->type === 'form') {
                $safeFields = $result->formFields;
                unset($safeFields['signature']);
                $updates['request_payload'] = $safeFields;
            }

            $transaction->forceFill($updates)->save();

            $this->recordEvent($transaction, 'payment.initiated', $updates['status'] ?? $transaction->status, null, null, $result->rawResponse);

            return $result;
        }

        $freshFailed = $transaction->fresh();
        if ($freshFailed && ! in_array($freshFailed->status, ['paid', 'refunded'], true)) {
            $freshFailed->forceFill([
                'status' => TransactionStatus::Failed->value,
                'failed_at' => now(),
                'failure_reason' => mb_substr((string) $result->errorMessage, 0, 1000),
                'response_payload' => $result->rawResponse,
            ])->save();
        }

        $this->recordEvent($transaction, 'payment.initiation_failed', 'failed', true, null, ['error' => $result->errorMessage]);

        return $result;
    }

    /**
     * Create a fresh transaction attempt for an unpaid order (for retrying with a new or different gateway).
     */
    public function createAttemptForOrder(Order $order, string $gatewayCode): PaymentTransaction
    {
        if ($order->isPaid()) {
            throw new InvalidArgumentException('Order is already paid.');
        }

        if (! $this->isAvailable($gatewayCode)) {
            throw new InvalidArgumentException('Selected payment gateway is unavailable.');
        }

        $gatewayModel = PaymentGateway::where('code', $gatewayCode)->where('is_enabled', true)->firstOrFail();

        PaymentTransaction::where('order_id', $order->id)
            ->whereIn('status', [TransactionStatus::Pending->value, TransactionStatus::Initiated->value])
            ->update([
                'status' => TransactionStatus::Cancelled->value,
                'failure_reason' => 'Superseded by a new payment attempt.',
                'updated_at' => now(),
            ]);

        $tx = PaymentTransaction::create([
            'order_id' => $order->id,
            'payment_gateway_id' => $gatewayModel->id,
            'user_id' => $order->user_id,
            'amount' => (int) $order->total_amount,
            'currency' => 'NPR',
            'status' => TransactionStatus::Pending->value,
            'transaction_uuid' => 'MB-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(4))).'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 4)),
        ]);

        Order::whereKey($order->id)->update([
            'payment_method' => $gatewayCode,
            'payment_gateway_id' => $gatewayModel->id,
        ]);

        return $tx->fresh(['order', 'gateway']);
    }

    public function handleEsewaSuccess(array $query, string $transactionUuid, ?string $ip = null): array
    {
        $tx = PaymentTransaction::with(['order', 'gateway'])
            ->where('transaction_uuid', $transactionUuid)
            ->first();

        if (! $tx || $tx->gateway?->code !== 'esewa') {
            $this->recordEvent(null, 'esewa.unknown_transaction', null, null, null, ['uuid' => $transactionUuid], $ip);

            return ['outcome' => 'not_found', 'transaction' => null, 'order' => null];
        }

        if ($tx->isPaid()) {
            $this->recordEvent($tx, 'payment.duplicate_callback', 'paid', true, (int) $tx->amount, $query, $ip);

            return ['outcome' => 'already_paid', 'transaction' => $tx->fresh(), 'order' => $tx->order->fresh()];
        }

        return $this->runCallbackVerification($tx, $query, fn ($driver, $config) => $driver->verifyCallback($query, $tx, $config), $ip, 'esewa.callback');
    }

    public function handleEsewaFailure(array $query, string $transactionUuid, ?string $ip = null): array
    {
        $tx = PaymentTransaction::with(['order', 'gateway'])->where('transaction_uuid', $transactionUuid)->first();
        if (! $tx || $tx->gateway?->code !== 'esewa') {
            return ['outcome' => 'not_found', 'transaction' => null, 'order' => null];
        }

        if ($tx->isPaid()) {
            $this->recordEvent($tx, 'esewa.failure_after_paid', 'paid', null, (int) $tx->amount, $query, $ip);

            return ['outcome' => 'already_paid', 'transaction' => $tx->fresh(), 'order' => $tx->order->fresh()];
        }

        PaymentTransaction::whereKey($tx->id)
            ->whereNotIn('status', ['paid', 'refunded'])
            ->update([
                'status' => TransactionStatus::Failed->value,
                'failed_at' => now(),
                'failure_reason' => 'Payment failed or was cancelled at eSewa before completion.',
            ]);

        $this->recordEvent($tx, 'esewa.failure_return', 'failed', null, null, $query, $ip);

        return ['outcome' => 'failed', 'transaction' => $tx->fresh(), 'order' => $tx->order->fresh()];
    }

    public function handleKhaltiCallback(array $query, ?string $ip = null): array
    {
        $pidx = (string) ($query['pidx'] ?? '');
        $poId = (string) ($query['purchase_order_id'] ?? '');

        // Only the pidx Khalti issued to us identifies a transaction. purchase_order_id is
        // browser-controlled, so it is never used to select or rebind one.
        $tx = $pidx !== '' ? PaymentTransaction::with(['order', 'gateway'])->where('pidx', $pidx)->first() : null;

        if (! $tx || $tx->gateway?->code !== 'khalti') {
            $this->recordEvent(null, 'khalti.unknown_transaction', null, null, null, ['pidx' => $pidx, 'purchase_order_id' => $poId], $ip);

            return ['outcome' => 'not_found', 'transaction' => null, 'order' => null];
        }

        if ($tx->isPaid()) {
            $this->recordEvent($tx, 'payment.duplicate_callback', 'paid', true, (int) $tx->amount, ['pidx' => $pidx], $ip);

            return ['outcome' => 'already_paid', 'transaction' => $tx->fresh(), 'order' => $tx->order->fresh()];
        }

        return $this->runCallbackVerification($tx, $query, fn ($driver, $config) => $driver->verifyCallback($query, $tx, $config), $ip, 'khalti.callback');
    }

    /**
     * Customer/admin-triggered server-to-server status refresh ("Check payment status").
     * Never trusts browser parameters — always queries the gateway API directly.
     */
    public function refreshStatus(PaymentTransaction $transaction): string
    {
        $transaction->loadMissing(['gateway', 'order']);
        if ($transaction->isPaid() || $transaction->status === 'refunded') {
            return 'already_paid';
        }

        $gatewayModel = $transaction->gateway;
        if (! $gatewayModel) {
            return 'pending';
        }

        $driver = $this->gateway((string) $gatewayModel->code);
        $result = $driver->lookupStatus($transaction->fresh(['order']), $gatewayModel);

        $out = $this->applyVerificationOutcome($transaction, $result, 'payment.status_refresh', request()?->ip());

        return $out['outcome'];
    }

    private function runCallbackVerification(PaymentTransaction $tx, array $payload, callable $verifier, ?string $ip, string $eventType): array
    {
        try {
            $driver = $this->gateway((string) $tx->gateway->code);
            $result = $verifier($driver, $tx->gateway);
        } catch (Throwable $e) {
            report($e);

            return ['outcome' => 'pending', 'transaction' => $tx->fresh(), 'order' => $tx->order->fresh()];
        }

        return $this->applyVerificationOutcome($tx, $result, $eventType, $ip, $payload);
    }

    private function applyVerificationOutcome(PaymentTransaction $tx, PaymentVerificationResult $result, string $eventType, ?string $ip = null, array $callbackPayload = []): array
    {
        $tx = $tx->fresh(['order', 'gateway']);
        $order = $tx->order;

        $this->recordEvent(
            $tx,
            $eventType,
            $result->status,
            $result->signatureValid,
            $result->amountPaisa,
            ['callback' => $callbackPayload !== [] ? array_slice($callbackPayload, 0, 30, true) : [], 'message' => $result->message],
            $ip,
        );

        // Already-paid transactions are immutable by later failure/cancel/replay callbacks.
        if ($tx->isPaid() && $result->status !== 'refunded') {
            return ['outcome' => 'already_paid', 'transaction' => $tx->fresh(), 'order' => $order->fresh()];
        }

        if ($result->verified && $result->status === 'paid' && $result->amountPaisa === (int) $tx->amount) {
            $fulfillment = $this->orders->fulfillVerifiedPayment($tx, $result->gatewayReference, $result->raw);
            log_activity('payment.verified', $order, 'Payment verified via gateway', [
                'transaction_id' => $tx->id,
                'reference' => $result->gatewayReference,
                'outcome' => $fulfillment,
            ]);

            if ($fulfillment === 'paid') {
                $this->recordEvent($tx, 'payment.paid', 'paid', true, $result->amountPaisa, ['reference' => $result->gatewayReference], $ip);
            }

            return [
                'outcome' => $fulfillment === 'paid' || $fulfillment === 'already_paid' ? $fulfillment : $fulfillment,
                'transaction' => $tx->fresh(['gateway']),
                'order' => $order->fresh(),
            ];
        }

        if ($result->status === 'refunded') {
            if ($tx->isPaid()) {
                DB::transaction(function () use ($tx, $order): void {
                    PaymentTransaction::whereKey($tx->id)->update(['status' => TransactionStatus::Refunded->value]);
                    Order::whereKey($order->id)->update(['payment_status' => PaymentStatus::Refunded->value]);
                });
            }

            return ['outcome' => 'refunded', 'transaction' => $tx->fresh(), 'order' => $order->fresh()];
        }

        if ($result->status === 'pending' || ! $result->signatureValid && $result->status === 'pending') {
            return ['outcome' => 'pending', 'transaction' => $tx->fresh(), 'order' => $order->fresh()];
        }

        if ($result->status === 'cancelled') {
            PaymentTransaction::whereKey($tx->id)
                ->whereNotIn('status', ['paid', 'refunded'])
                ->update([
                    'status' => TransactionStatus::Cancelled->value,
                    'failure_reason' => $result->message,
                ]);
            $this->recordEvent($tx, 'payment.cancelled', 'cancelled', $result->signatureValid, $result->amountPaisa, [], $ip);

            return ['outcome' => 'cancelled', 'transaction' => $tx->fresh(), 'order' => $order->fresh()];
        }

        // Failed outcome: never cancel/release order stock solely because of failure or forged signature.
        $wasAlreadyFailed = $tx->status === TransactionStatus::Failed->value;
        PaymentTransaction::whereKey($tx->id)
            ->whereNotIn('status', ['paid', 'refunded'])
            ->update([
                'status' => TransactionStatus::Failed->value,
                'failed_at' => now(),
                'failure_reason' => mb_substr((string) ($result->message ?: 'Payment failed'), 0, 1000),
            ]);

        $this->recordEvent(
            $tx,
            $result->signatureValid ? 'payment.failed' : 'payment.signature_failed',
            'failed',
            $result->signatureValid,
            $result->amountPaisa,
            ['message' => $result->message],
            $ip,
        );

        if ($result->signatureValid && ! $wasAlreadyFailed && $order) {
            $this->notifications->paymentFailed($order, $tx->fresh(['gateway']), (string) ($result->message ?: 'Payment failed'));
        }

        return [
            'outcome' => $result->signatureValid ? 'failed' : 'invalid_signature',
            'transaction' => $tx->fresh(),
            'order' => $order->fresh(),
        ];
    }

    private function recordEvent(?PaymentTransaction $tx, string $type, ?string $status, ?bool $sigValid, ?int $amountReceived, array $payload, ?string $ip = null): void
    {
        try {
            PaymentEvent::create([
                'payment_transaction_id' => $tx?->id,
                'order_id' => $tx?->order_id,
                'payment_gateway_id' => $tx?->payment_gateway_id,
                'event_type' => $type,
                'status' => $status,
                'signature_valid' => $sigValid,
                'amount_expected' => $tx ? (int) $tx->amount : null,
                'amount_received' => $amountReceived,
                'payload' => $this->sanitizePayload($payload),
                'ip_address' => $ip ?? (app()->runningInConsole() ? null : request()?->ip()),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function sanitizePayload(array $payload): array
    {
        $clean = [];
        foreach ($payload as $k => $v) {
            $key = strtolower((string) $k);
            if (str_contains($key, 'secret') || $key === 'authorization' || str_contains($key, 'password')) {
                $clean[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $clean[$k] = $this->sanitizePayload($v);
            } elseif (is_scalar($v) || $v === null) {
                $clean[$k] = is_string($v) ? mb_substr($v, 0, 500) : $v;
            }
        }

        return $clean;
    }
}
