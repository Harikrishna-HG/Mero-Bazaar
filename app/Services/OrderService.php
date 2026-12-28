<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\StoreNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private InventoryService $inventory,
        private CouponService $coupons,
        private NotificationService $notifications,
    ) {}

    public function transitionTo(Order $order, OrderStatus|string $newStatus, ?User $actor = null, ?string $note = null): Order
    {
        $target = $newStatus instanceof OrderStatus ? $newStatus : OrderStatus::from($newStatus);
        $currentValue = (string) $order->getRawOriginal('status');
        $current = OrderStatus::from($currentValue);

        if ($current === $target) {
            return $order->fresh();
        }

        if (! $current->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => "Cannot change order status from {$current->label()} to {$target->label()}.",
            ]);
        }

        $isUnpaid = in_array($order->payment_status, [PaymentStatus::Pending->value, PaymentStatus::Failed->value], true);
        if ($isUnpaid && $order->payment_method !== 'cod' && in_array($target, [OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered], true)) {
            throw ValidationException::withMessages([
                'status' => 'This online payment is not verified yet. Wait for the payment, or switch the order to Cash on Delivery.',
            ]);
        }

        if ($target === OrderStatus::Cancelled && $order->isPaid()) {
            throw ValidationException::withMessages([
                'status' => 'Paid orders cannot be cancelled directly. Please process a return/refund instead.',
            ]);
        }

        DB::transaction(function () use ($order, $current, $target, $actor, $note): void {
            $updates = ['status' => $target->value];

            if ($target === OrderStatus::Cancelled) {
                $this->inventory->releaseForOrder($order);
                $this->inventory->reverseSaleCountsIfNeeded($order);
                $this->coupons->releaseForOrder($order);
                $updates['cancelled_at'] = now();
                $updates['cancellation_reason'] = $note;
                PaymentTransaction::where('order_id', $order->id)
                    ->whereIn('status', [TransactionStatus::Pending->value, TransactionStatus::Initiated->value])
                    ->update(['status' => TransactionStatus::Cancelled->value, 'updated_at' => now()]);
            }

            if (in_array($target, [OrderStatus::Confirmed, OrderStatus::Processing], true) && $order->stock_reserved) {
                $this->inventory->convertForOrder($order);
            }

            if ($target === OrderStatus::Delivered) {
                $updates['delivered_at'] = now();
                if ($order->payment_method === 'cod' && $order->payment_status !== PaymentStatus::Paid->value) {
                    $updates['payment_status'] = PaymentStatus::Paid->value;
                    $updates['paid_at'] = now();
                }
            }

            Order::whereKey($order->id)->update($updates);
            $order->refresh();

            if ($target === OrderStatus::Delivered) {
                if ($order->payment_method === 'cod') {
                    $this->markCodTransactionPaid($order, $actor);
                }
                $shipment = Shipment::firstOrNew(['order_id' => $order->id]);
                $shipment->fill([
                    'shipping_method_id' => $order->shipping_method_id,
                    'status' => 'delivered',
                    'shipped_at' => $shipment->shipped_at ?? now(),
                    'delivered_at' => now(),
                ])->save();
            }

            if ($target === OrderStatus::Shipped) {
                $shipment = Shipment::firstOrNew(['order_id' => $order->id]);
                $shipment->fill([
                    'shipping_method_id' => $order->shipping_method_id,
                    'status' => 'shipped',
                    'shipped_at' => $shipment->shipped_at ?? now(),
                    'estimated_delivery_at' => $shipment->estimated_delivery_at ?? now()->addDays(5),
                ])->save();
            }

            if ($target === OrderStatus::Returned) {
                Shipment::where('order_id', $order->id)->update(['status' => 'returned', 'updated_at' => now()]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $actor?->id ?? auth()->id(),
                'type' => 'status',
                'status' => $target->value,
                'previous_status' => $current->value,
                'note' => $note,
            ]);
        });

        $fresh = $order->fresh(['shipment', 'user']);
        if ($target === OrderStatus::Cancelled) {
            $this->notifications->orderCancelled($fresh, $note);
        } else {
            $this->notifications->orderStatusChanged($fresh, $currentValue);
        }

        return $fresh;
    }

    public function cancelByCustomer(Order $order, User $user, string $reason = 'Cancelled by customer'): Order
    {
        if ((int) $order->user_id !== (int) $user->id) {
            abort(403);
        }

        if ($order->isPaid()) {
            throw ValidationException::withMessages([
                'order' => 'This order is already paid. Please submit a return/refund request from your order details page.',
            ]);
        }

        if (! in_array($order->status, [OrderStatus::Pending->value, OrderStatus::Confirmed->value], true)) {
            throw ValidationException::withMessages([
                'order' => 'This order can no longer be cancelled.',
            ]);
        }

        return $this->transitionTo($order, OrderStatus::Cancelled, $user, $reason);
    }

    /**
     * Switch an unpaid pending/confirmed online order to Cash on Delivery.
     */
    public function switchToCod(Order $order, ?User $actor = null): Order
    {
        if ($order->isPaid() || $order->status === OrderStatus::Cancelled->value) {
            throw ValidationException::withMessages(['payment' => 'This order can no longer be switched to Cash on Delivery.']);
        }

        $gateway = PaymentGateway::where('code', 'cod')->where('is_enabled', true)->firstOrFail();

        DB::transaction(function () use ($order, $gateway, $actor): void {
            PaymentTransaction::where('order_id', $order->id)
                ->whereIn('status', [TransactionStatus::Pending->value, TransactionStatus::Initiated->value])
                ->update(['status' => TransactionStatus::Cancelled->value, 'updated_at' => now()]);

            $wasPending = $order->status === OrderStatus::Pending->value;

            $order->forceFill([
                'payment_method' => 'cod',
                'payment_gateway_id' => $gateway->id,
                'status' => OrderStatus::Confirmed->value,
            ])->save();

            if ($order->stock_reserved) {
                $this->inventory->convertForOrder($order);
            }

            PaymentTransaction::create([
                'order_id' => $order->id,
                'payment_gateway_id' => $gateway->id,
                'user_id' => $order->user_id,
                'amount' => (int) $order->total_amount,
                'currency' => 'NPR',
                'status' => TransactionStatus::Pending->value,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $actor?->id ?? $order->user_id,
                'type' => 'payment',
                'status' => PaymentStatus::Pending->value,
                'previous_status' => 'online',
                'note' => 'Payment method changed to Cash on Delivery.',
            ]);

            if ($wasPending) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'user_id' => $actor?->id ?? $order->user_id,
                    'type' => 'status',
                    'status' => OrderStatus::Confirmed->value,
                    'previous_status' => OrderStatus::Pending->value,
                    'note' => 'Order confirmed as Cash on Delivery.',
                ]);
            }
        });

        return $order->fresh(['paymentTransactions']);
    }

    public function markCodCollected(Order $order, ?User $actor = null): Order
    {
        if ($order->payment_method !== 'cod') {
            throw ValidationException::withMessages(['payment' => 'This order is not a Cash on Delivery order.']);
        }

        if ($order->isPaid()) {
            return $order;
        }

        DB::transaction(function () use ($order, $actor): void {
            Order::whereKey($order->id)->update([
                'payment_status' => PaymentStatus::Paid->value,
                'paid_at' => now(),
            ]);

            $order->refresh();
            $this->inventory->convertForOrder($order);
            $this->markCodTransactionPaid($order, $actor);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $actor?->id ?? auth()->id(),
                'type' => 'payment',
                'status' => PaymentStatus::Paid->value,
                'previous_status' => PaymentStatus::Pending->value,
                'note' => 'Cash on delivery payment collected.',
            ]);
        });

        $fresh = $order->fresh(['user', 'paymentTransactions.gateway']);
        $tx = $fresh->paymentTransactions->where('status', TransactionStatus::Paid->value)->sortByDesc('id')->first();
        if ($tx) {
            $this->notifications->paymentVerified($fresh, $tx);
        }

        return $fresh;
    }

    /**
     * Apply a verified successful gateway payment atomically and idempotently.
     *
     * Returns: paid | already_paid | late_payment_review | duplicate_payment_review
     */
    public function fulfillVerifiedPayment(PaymentTransaction $transaction, ?string $gatewayReference = null, array $responsePayload = []): string
    {
        $outcome = 'paid';
        $orderId = (int) $transaction->order_id;

        DB::transaction(function () use ($transaction, $gatewayReference, $responsePayload, &$outcome): void {
            $freshTx = PaymentTransaction::whereKey($transaction->id)->firstOrFail();
            $order = Order::whereKey($freshTx->order_id)->firstOrFail();

            if (in_array($freshTx->status, [TransactionStatus::Paid->value, TransactionStatus::Refunded->value], true)) {
                $outcome = 'already_paid';

                return;
            }

            $alreadyPaidElsewhere = $order->payment_status === PaymentStatus::Paid->value;

            $affected = PaymentTransaction::whereKey($freshTx->id)
                ->whereNotIn('status', [TransactionStatus::Paid->value, TransactionStatus::Refunded->value])
                ->update([
                    'status' => TransactionStatus::Paid->value,
                    'verified_at' => now(),
                    'paid_at' => now(),
                    'gateway_transaction_id' => $gatewayReference ?: $freshTx->gateway_transaction_id,
                    'response_payload' => $responsePayload !== [] ? json_encode($responsePayload) : ($freshTx->getRawOriginal('response_payload') ?? null),
                    'failure_reason' => null,
                ]);

            if ($affected !== 1) {
                $outcome = 'already_paid';

                return;
            }

            // Order was already cancelled (e.g., reservation expired): record real money received,
            // keep order cancelled (never oversell released stock), and require admin review/refund.
            if ($order->status === OrderStatus::Cancelled->value) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'user_id' => null,
                    'type' => 'note',
                    'status' => 'late_payment',
                    'previous_status' => 'cancelled',
                    'note' => 'Payment arrived for an already-cancelled order. Refund required (transaction #'.$freshTx->id.').',
                ]);
                log_activity('payment.late_on_cancelled_order', $order, 'Verified payment arrived on cancelled order', ['transaction_id' => $freshTx->id]);
                $outcome = 'late_payment_review';

                return;
            }

            // Duplicate payment across a second transaction for an already-paid order.
            if ($alreadyPaidElsewhere) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'user_id' => null,
                    'type' => 'payment',
                    'status' => 'duplicate_payment',
                    'previous_status' => (string) $order->payment_status,
                    'note' => 'Duplicate payment received on a second transaction — manual refund review required.',
                ]);
                log_activity('payment.duplicate_received', $order, 'Duplicate verified payment received', ['transaction_id' => $freshTx->id]);
                $outcome = 'duplicate_payment_review';

                return;
            }

            $previousPaymentStatus = (string) $order->payment_status;
            $wasPending = $order->status === OrderStatus::Pending->value;

            $orderUpdates = [
                'payment_status' => PaymentStatus::Paid->value,
                'paid_at' => $order->paid_at ?? now(),
                'payment_method' => $freshTx->gateway?->code ?? $order->payment_method,
                'payment_gateway_id' => $freshTx->payment_gateway_id,
            ];

            if ($wasPending) {
                $orderUpdates['status'] = OrderStatus::Confirmed->value;
            }

            Order::whereKey($order->id)->update($orderUpdates);
            $order->refresh();

            $this->inventory->convertForOrder($order);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => null,
                'type' => 'payment',
                'status' => PaymentStatus::Paid->value,
                'previous_status' => $previousPaymentStatus,
                'note' => 'Payment verified with gateway (transaction #'.$freshTx->id.').',
            ]);

            if ($wasPending) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'user_id' => null,
                    'type' => 'status',
                    'status' => OrderStatus::Confirmed->value,
                    'previous_status' => OrderStatus::Pending->value,
                    'note' => 'Order confirmed automatically after payment verification.',
                ]);
            }
        });

        $freshOrder = Order::with(['user', 'shipment'])->find($orderId);

        if ($outcome === 'paid' && $freshOrder) {
            $this->notifications->paymentVerified($freshOrder, $transaction->fresh(['gateway']));
        } elseif (in_array($outcome, ['late_payment_review', 'duplicate_payment_review'], true) && $freshOrder) {
            $label = $outcome === 'late_payment_review' ? 'Late payment on cancelled order' : 'Duplicate payment received';
            $admins = User::admins()->active()->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new StoreNotification(
                    title: $label.' — '.$freshOrder->order_number,
                    message: 'A verified payment of '.money((int) $transaction->amount).' requires manual review/refund for order '.$freshOrder->order_number.'.',
                    actionUrl: safe_route('admin.orders.show', $freshOrder, false),
                    actionText: 'Review Order',
                    category: 'payment',
                    mandatory: true,
                    icon: 'exclamation-triangle',
                    level: 'danger',
                ));
            }
        }

        return $outcome;
    }

    public function canRequestReturn(Order $order): bool
    {
        $days = max(1, settings()->integer('return_window_days', 7));

        return $order->status === OrderStatus::Delivered->value
            && $order->delivered_at !== null
            && $order->delivered_at->copy()->addDays($days)->isFuture()
            && ! $order->returnRequests()->whereIn('status', ReturnRequest::ACTIVE_STATUSES)->exists();
    }

    public function createReturnRequest(Order $order, User $user, array $data): ReturnRequest
    {
        if ((int) $order->user_id !== (int) $user->id) {
            abort(403);
        }

        if ($order->status !== OrderStatus::Delivered->value || ! $order->delivered_at) {
            throw ValidationException::withMessages([
                'order' => 'Only delivered orders are eligible for return or refund requests.',
            ]);
        }

        $days = max(1, settings()->integer('return_window_days', 7));
        if ($order->delivered_at->copy()->addDays($days)->isPast()) {
            throw ValidationException::withMessages([
                'order' => "The return window of {$days} days after delivery has passed.",
            ]);
        }

        $hasActive = $order->returnRequests()->whereIn('status', ['requested', 'approved', 'received'])->exists();
        if ($hasActive) {
            throw ValidationException::withMessages([
                'order' => 'An active return request already exists for this order.',
            ]);
        }

        $refundAmount = isset($data['refund_amount']) ? (int) $data['refund_amount'] : (int) $order->total_amount;
        $refundAmount = max(1, min($refundAmount, (int) $order->total_amount));

        $return = ReturnRequest::create([
            'return_number' => 'RET'.now()->format('Ymd').strtoupper(bin2hex(random_bytes(3))),
            'order_id' => $order->id,
            'user_id' => $user->id,
            'status' => 'requested',
            'reason' => $data['reason'],
            'description' => $data['description'] ?? null,
            'resolution' => $data['resolution'] ?? 'refund',
            'refund_amount' => $refundAmount,
            'items' => isset($data['items']) && is_array($data['items']) ? $data['items'] : null,
        ]);

        $this->notifications->returnRequested($return);

        return $return;
    }

    public function reviewReturn(ReturnRequest $return, string $action, User $actor, ?string $notes = null, ?int $refundAmount = null): ReturnRequest
    {
        $allowed = [
            'requested' => ['approve', 'reject', 'cancel'],
            'approved' => ['receive', 'cancel'],
            'received' => ['refund'],
        ];
        if (! in_array($action, $allowed[$return->status] ?? [], true)) {
            throw ValidationException::withMessages([
                'return' => "Cannot perform '{$action}' on a return request in '{$return->status}' status.",
            ]);
        }

        $statusMap = [
            'approve' => 'approved',
            'reject' => 'rejected',
            'cancel' => 'cancelled',
            'receive' => 'received',
            'refund' => 'refunded',
        ];

        if ($action === 'refund') {
            $order = $return->order;
            $amount = $refundAmount ?? (int) ($return->refund_amount ?? $order->total_amount);
            $refund = app(RefundService::class)->create($order, $actor, [
                'amount' => $amount,
                'reason' => 'Return '.$return->return_number.': '.$return->reason,
                'method' => 'manual',
                'request_token' => 'return-'.$return->id,
                'gateway_reference' => $notes ?: 'Approved return refund #'.$return->return_number,
            ]);

            if ($refund->status !== 'completed') {
                throw ValidationException::withMessages(['refund' => $refund->failure_reason ?: 'Refund could not be completed.']);
            }
        }

        if ($action === 'receive') {
            $this->restockReturnItems($return, $actor);
        }

        $return->update([
            'status' => $statusMap[$action],
            'admin_notes' => $notes !== null ? trim((string) $return->admin_notes."\n".$notes) : $return->admin_notes,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ]);

        if ($action === 'refund' && $return->resolution === 'refund') {
            try {
                $this->transitionTo($return->order->fresh(), OrderStatus::Returned, $actor, 'Order returned — '.$return->return_number);
            } catch (ValidationException) {
                // Order transition rules may forbid moving to returned from earlier states.
            }
        }

        $fresh = $return->fresh(['user', 'order']);
        $this->notifications->returnUpdated($fresh);

        return $fresh;
    }

    private function restockReturnItems(ReturnRequest $return, User $actor): void
    {
        $order = $return->order()->with('items')->firstOrFail();
        $requestedItems = is_array($return->items) ? $return->items : [];

        foreach ($order->items as $orderItem) {
            $qty = 0;
            if ($requestedItems !== []) {
                foreach ($requestedItems as $ri) {
                    if (isset($ri['order_item_id']) && (int) $ri['order_item_id'] === (int) $orderItem->id) {
                        $qty += (int) ($ri['quantity'] ?? 0);
                    }
                }
            } else {
                $qty = (int) $orderItem->quantity;
            }

            if ($qty > 0 && $orderItem->product_id) {
                $this->inventory->adjust(
                    (int) $orderItem->product_id,
                    $orderItem->product_variant_id ? (int) $orderItem->product_variant_id : null,
                    min($qty, (int) $orderItem->quantity),
                    'return_restock',
                    'Return '.$return->return_number.' received',
                    $actor->id,
                    $return->return_number,
                );
            }
        }
    }

    private function markCodTransactionPaid(Order $order, ?User $actor): void
    {
        $gateway = PaymentGateway::where('code', 'cod')->first();
        if (! $gateway) {
            return;
        }

        $tx = PaymentTransaction::where('order_id', $order->id)
            ->where('payment_gateway_id', $gateway->id)
            ->latest('id')
            ->first();

        $payload = [
            'order_id' => $order->id,
            'payment_gateway_id' => $gateway->id,
            'user_id' => $order->user_id,
            'amount' => (int) $order->total_amount,
            'currency' => 'NPR',
            'status' => TransactionStatus::Paid->value,
            'verified_at' => now(),
            'paid_at' => now(),
        ];

        if ($tx) {
            $tx->update($payload);
        } else {
            PaymentTransaction::create($payload);
        }
    }
}
