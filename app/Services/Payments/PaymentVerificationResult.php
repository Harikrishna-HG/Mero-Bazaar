<?php

namespace App\Services\Payments;

class PaymentVerificationResult
{
    public function __construct(
        public bool $verified,
        public string $status, // paid | pending | failed | cancelled | refunded
        public ?int $amountPaisa = null,
        public ?string $gatewayReference = null,
        public ?string $message = null,
        public bool $signatureValid = true,
        public array $raw = [],
    ) {}

    public static function paid(int $amountPaisa, ?string $reference = null, array $raw = []): self
    {
        return new self(true, 'paid', $amountPaisa, $reference, null, true, $raw);
    }

    public static function pending(string $message = 'Payment is still pending confirmation.', array $raw = [], bool $signatureValid = true): self
    {
        return new self(false, 'pending', null, null, $message, $signatureValid, $raw);
    }

    public static function failed(string $message, string $status = 'failed', bool $signatureValid = true, array $raw = [], ?int $amountPaisa = null): self
    {
        return new self(false, $status, $amountPaisa, null, $message, $signatureValid, $raw);
    }
}
