<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RefundService
{
    public function __construct(
        private PaymentManager $paymentManager,
        private NotificationService $notifications,
    ) {}

    /**
     * Create a refund (idempotent by request_token) via gateway API or audited manual record.
     *
     * $data keys:
     *  - amount (int paisa, required)
     *  - reason (string, required)
     *  - method ('gateway' | 'manual' | 'cash')
     *  - request_token (string, required — prevents duplicate submissions & gateway double-refunds)
     *  - payment_transaction_id (optional — defaults to order's latest paid transaction)
     *  - mobile (optional — required for Khalti bank account refunds)
     *  - gateway_reference (required for manual/cash — portal reference ID or cash receipt number)
     */
    public function create(Order $order, User $admin, array $data): Refund
    {
        $requestToken = trim((string) ($data['request_token'] ?? ''));
        if ($requestToken === '') {
            throw ValidationException::withMessages(['request_token' => 'Missing idempotency request token. Please reload the page.']);
        }

        $existing = Refund::where('request_token', $requestToken)->first();
        if ($existing) {
            return $existing;
        }

        $amount = (int) ($data['amount'] ?? 0);
        $reason = trim((string) ($data['reason'] ?? ''));
        $method = (string) ($data['method'] ?? 'manual');
        $driver = null;

        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Refund amount must be greater than zero.']);
        }
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Please provide a reason for the refund.']);
        }
        if (! in_array($method, ['gateway', 'manual', 'cash'], true)) {
            throw ValidationException::withMessages(['method' => 'Invalid refund method.']);
        }

        $remainingCap = $this->refundableAmount($order);
        if ($remainingCap <= 0) {
            throw ValidationException::withMessages(['amount' => 'This order has no received payment left to refund.']);
        }
        if ($amount > $remainingCap) {
            throw ValidationException::withMessages([
                'amount' => 'Refund amount exceeds remaining refundable balance of '.money($remainingCap).'.',
            ]);
        }

        $txQuery = $order->paymentTransactions()->where('status', TransactionStatus::Paid->value)->latest('id');
        $tx = ! empty($data['payment_transaction_id'])
            ? $order->paymentTransactions()->where('status', TransactionStatus::Paid->value)->whereKey((int) $data['payment_transaction_id'])->first()
            : $txQuery->first();

        if (! $tx && $method === 'gateway') {
            throw ValidationException::withMessages([
                'payment_transaction_id' => 'No verified paid transaction found for a gateway refund.',
            ]);
        }

        if ($method === 'gateway') {
            if (! $tx) {
                throw ValidationException::withMessages(['payment_transaction_id' => 'Paid transaction not found.']);
            }
            $tx->loadMissing('gateway');
            $code = $tx->gateway?->code ?? '';
            $driver = $this->paymentManager->gateway($code);
            if (! $driver->supportsRefund()) {
                throw ValidationException::withMessages([
                    'method' => 'This payment gateway does not offer a public refund-initiation API. Process the refund in the provider merchant portal first, then record it here as a Manual refund with the portal reference.',
                ]);
            }
        }

        if (in_array($method, ['manual', 'cash'], true) && blank($data['gateway_reference'] ?? null)) {
            throw ValidationException::withMessages([
                'gateway_reference' => 'A merchant portal reference ID or cash receipt number is required for manual refund records.',
            ]);
        }

        try {
            $refund = DB::transaction(function () use ($order, $tx, $admin, $data, $amount, $reason, $method, $requestToken): Refund {
                // Re-read inside the transaction so two simultaneous refunds cannot exceed the money received.
                if ($amount > $this->refundableAmount($order)) {
                    throw ValidationException::withMessages(['amount' => 'Another refund was just recorded for this order. Please review the balance.']);
                }

                return Refund::create([
                    'refund_number' => 'RF'.now()->format('Ymd').strtoupper(Str::random(6)),
                    'request_token' => $requestToken,
                    'order_id' => $order->id,
                    'payment_transaction_id' => $tx?->id,
                    'processed_by' => $admin->id,
                    'amount' => $amount,
                    'reason' => $reason,
                    'method' => $method,
                    'is_partial' => $amount < (int) $order->total_amount,
                    'status' => 'processing',
                    'mobile' => $data['mobile'] ?? null,
                ]);
            });
        } catch (QueryException $e) {
            // Concurrent duplicate submission lost the unique request_token race.
            $winner = Refund::where('request_token', $requestToken)->first();
            if ($winner) {
                return $winner;
            }

            throw $e;
        }

        if ($method === 'gateway') {
            $tx->loadMissing(['gateway', 'order']);
            $gatewayModel = $tx->gateway;
            $result = $driver->refund(
                $tx,
                $gatewayModel,
                $amount,
                ['mobile' => $refund->mobile],
            );

            if (! $result->success) {
                $refund->update([
                    'status' => 'failed',
                    'failure_reason' => $result->message,
                    'gateway_response' => $result->raw,
                ]);

                log_activity('refund.failed', $refund, 'Gateway refund failed', [
                    'amount' => $amount,
                    'method' => 'gateway',
                    'order_number' => $order->order_number,
                ]);
                $this->notifications->refundUpdated($refund->fresh(['order']));

                return $refund->fresh();
            }

            DB::transaction(function () use ($refund, $order, $result, $tx): void {
                $refund->update([
                    'status' => 'completed',
                    'gateway_reference' => $result->reference ?: $tx->gateway_transaction_id,
                    'gateway_response' => $result->raw,
                    'processed_at' => now(),
                ]);
                $this->applyCompletedRefundTotals($order->fresh(), $refund->fresh());
            });

            log_activity('refund.completed', $refund, 'Gateway refund completed', [
                'amount' => $amount,
                'reference' => $refund->gateway_reference,
            ]);
            $this->notifications->refundUpdated($refund->fresh(['order']));

            return $refund->fresh();
        }

        // Manual / cash refund already physically executed by admin; record with audit reference.
        DB::transaction(function () use ($refund, $order, $data): void {
            $refund->update([
                'status' => 'completed',
                'gateway_reference' => trim((string) $data['gateway_reference']),
                'processed_at' => now(),
            ]);
            $this->applyCompletedRefundTotals($order->fresh(), $refund->fresh());
        });

        log_activity('refund.recorded_manual', $refund, 'Manual refund recorded with reference', [
            'amount' => $amount,
            'method' => $method,
            'reference' => $refund->gateway_reference,
        ]);
        $this->notifications->refundUpdated($refund->fresh(['order']));

        return $refund->fresh();
    }

    /**
     * Money actually received for the order, minus refunds that are completed or in progress.
     */
    public function refundableAmount(Order $order): int
    {
        $committed = (int) Refund::where('order_id', $order->id)->whereIn('status', ['completed', 'processing'])->sum('amount');

        return max(0, $this->receivedAmount($order) - $committed);
    }

    private function receivedAmount(Order $order): int
    {
        $received = (int) PaymentTransaction::where('order_id', $order->id)
            ->whereIn('status', [TransactionStatus::Paid->value, TransactionStatus::Refunded->value])
            ->sum('amount');

        $markedPaid = in_array($order->payment_status, [
            PaymentStatus::Paid->value, PaymentStatus::PartiallyRefunded->value, PaymentStatus::Refunded->value,
        ], true);

        return $received === 0 && $markedPaid ? (int) $order->total_amount : $received;
    }

    private function applyCompletedRefundTotals(Order $order, Refund $refund): void
    {
        $totalRefunded = (int) Refund::where('order_id', $order->id)->where('status', 'completed')->sum('amount');

        // Compare what the store still holds with the order total, so refunding a duplicate
        // payment leaves the order paid.
        $retained = $this->receivedAmount($order) - $totalRefunded;
        $newPaymentStatus = match (true) {
            $retained <= 0 => PaymentStatus::Refunded->value,
            $retained >= (int) $order->total_amount => PaymentStatus::Paid->value,
            default => PaymentStatus::PartiallyRefunded->value,
        };

        Order::whereKey($order->id)->update(['payment_status' => $newPaymentStatus]);

        if ($refund->payment_transaction_id) {
            $tx = PaymentTransaction::whereKey($refund->payment_transaction_id)->first();
            if ($tx && $tx->status !== TransactionStatus::Pending->value) {
                $txRefunded = (int) Refund::where('payment_transaction_id', $tx->id)->where('status', 'completed')->sum('amount');
                if ($txRefunded >= (int) $tx->amount) {
                    $tx->update(['status' => TransactionStatus::Refunded->value]);
                }
            }
        }
    }
}
