<?php

namespace App\Services\Payments;

class PaymentInitiationResult
{
    /**
     * @param  string  $type  redirect | form | cod | failure
     */
    public function __construct(
        public bool $success,
        public string $type,
        public ?string $paymentUrl = null,
        public array $formFields = [],
        public ?string $formAction = null,
        public ?string $errorMessage = null,
        public array $rawResponse = [],
        public ?string $pidx = null,
    ) {}

    public static function redirect(string $paymentUrl, array $raw = [], ?string $pidx = null): self
    {
        return new self(true, 'redirect', paymentUrl: $paymentUrl, rawResponse: $raw, pidx: $pidx);
    }

    public static function form(string $formAction, array $fields, array $raw = []): self
    {
        return new self(true, 'form', formAction: $formAction, formFields: $fields, rawResponse: $raw);
    }

    public static function cod(string $message = 'Order confirmed. Please pay in cash on delivery.'): self
    {
        return new self(true, 'cod', errorMessage: null, rawResponse: ['message' => $message]);
    }

    public static function failure(string $message, array $raw = []): self
    {
        return new self(false, 'failure', errorMessage: $message, rawResponse: $raw);
    }
}
