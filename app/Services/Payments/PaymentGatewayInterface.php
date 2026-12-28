<?php

namespace App\Services\Payments;

use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;

interface PaymentGatewayInterface
{
    public function code(): string;

    public function supportsRefund(): bool;

    /**
     * @return array<int, string> List of configuration error messages (empty = configured).
     */
    public function validateConfig(PaymentGateway $config): array;

    public function initiate(PaymentTransaction $transaction, PaymentGateway $config): PaymentInitiationResult;

    /**
     * Verify a browser redirect/callback payload. NEVER mark paid from redirect data alone:
     * implementations must verify signature (where applicable), merchant, amount, and server API status.
     */
    public function verifyCallback(array $payload, PaymentTransaction $transaction, PaymentGateway $config): PaymentVerificationResult;

    /**
     * Server-to-server status lookup directly with the payment provider.
     */
    public function lookupStatus(PaymentTransaction $transaction, PaymentGateway $config): PaymentVerificationResult;

    public function refund(PaymentTransaction $transaction, PaymentGateway $config, int $amountPaisa, array $options = []): RefundResult;
}
