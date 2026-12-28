<?php

namespace App\Services\Payments;

class RefundResult
{
    public function __construct(
        public bool $success,
        public ?string $reference = null,
        public string $message = '',
        public array $raw = [],
    ) {}

    public static function success(?string $reference, string $message, array $raw = []): self
    {
        return new self(true, $reference, $message, $raw);
    }

    public static function failure(string $message, array $raw = []): self
    {
        return new self(false, null, $message, $raw);
    }
}
