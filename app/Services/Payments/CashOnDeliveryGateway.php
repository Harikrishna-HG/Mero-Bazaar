<?php

namespace App\Services\Payments;

use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;

class CashOnDeliveryGateway implements PaymentGatewayInterface
{
    public function code(): string
    {
        return 'cod';
    }

    public function supportsRefund(): bool
    {
        return false;
    }

    public function validateConfig(PaymentGateway $config): array
    {
        return [];
    }

    public function initiate(PaymentTransaction $transaction, PaymentGateway $config): PaymentInitiationResult
    {
        return PaymentInitiationResult::cod('Order confirmed. Please prepare '.money((int) $transaction->amount).' for the delivery agent.');
    }

    public function verifyCallback(array $payload, PaymentTransaction $transaction, PaymentGateway $config): PaymentVerificationResult
    {
        return PaymentVerificationResult::pending('Cash on Delivery is paid upon physical collection.');
    }

    public function lookupStatus(PaymentTransaction $transaction, PaymentGateway $config): PaymentVerificationResult
    {
        if ($transaction->order && $transaction->order->payment_status === 'paid') {
            return PaymentVerificationResult::paid((int) $transaction->amount, $transaction->gateway_transaction_id);
        }

        return PaymentVerificationResult::pending('Cash not yet collected by delivery agent.');
    }

    public function refund(PaymentTransaction $transaction, PaymentGateway $config, int $amountPaisa, array $options = []): RefundResult
    {
        return RefundResult::failure('COD refunds are handled as manual cash refunds.');
    }
}
