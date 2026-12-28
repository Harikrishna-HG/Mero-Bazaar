<?php

namespace App\Services\Payments;

use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class EsewaGateway implements PaymentGatewayInterface
{
    public const FORM_SANDBOX = 'https://rc-epay.esewa.com.np/api/epay/main/v2/form';

    public const FORM_LIVE = 'https://epay.esewa.com.np/api/epay/main/v2/form';

    public const STATUS_SANDBOX = 'https://rc.esewa.com.np/api/epay/transaction/status/';

    public const STATUS_LIVE = 'https://esewa.com.np/api/epay/transaction/status/';

    public function code(): string
    {
        return 'esewa';
    }

    public function supportsRefund(): bool
    {
        // eSewa ePay v2 has no public merchant API to initiate refunds; refunds are done in
        // the eSewa merchant portal and recorded/synced here. Never fake a refund endpoint.
        return false;
    }

    public function formUrl(PaymentGateway $config): string
    {
        return $config->is_sandbox ? self::FORM_SANDBOX : self::FORM_LIVE;
    }

    public function statusUrl(PaymentGateway $config): string
    {
        return $config->is_sandbox ? self::STATUS_SANDBOX : self::STATUS_LIVE;
    }

    public function validateConfig(PaymentGateway $config): array
    {
        $errors = [];
        if (blank($config->merchant_id)) {
            $errors[] = 'Merchant product code (e.g., EPAYTEST for sandbox) is required.';
        }
        if (blank($config->secret_key)) {
            $errors[] = 'Secret key is required.';
        }

        $productCode = (string) $config->merchant_id;
        $secret = (string) $config->secret_key;
        if (! $config->is_sandbox && ($productCode === 'EPAYTEST' || $secret === '8gBm/:&EnhH.1/q')) {
            $errors[] = 'Public eSewa UAT test credentials cannot be used in Live mode.';
        }

        return $errors;
    }

    public function refund(PaymentTransaction $transaction, PaymentGateway $config, int $amountPaisa, array $options = []): RefundResult
    {
        // eSewa ePay v2 exposes no public merchant refund API; refunds are performed in
        // the merchant portal and recorded as manual refunds with a portal reference.
        return RefundResult::failure('eSewa refunds must be processed in the eSewa merchant portal and recorded as a manual refund.');
    }

    public function signRequest(string $totalAmount, string $transactionUuid, string $productCode, string $secret): string
    {
        $message = "total_amount={$totalAmount},transaction_uuid={$transactionUuid},product_code={$productCode}";

        return base64_encode(hash_hmac('sha256', $message, $secret, true));
    }

    public function initiate(PaymentTransaction $transaction, PaymentGateway $config): PaymentInitiationResult
    {
        $errors = $this->validateConfig($config);
        if ($errors !== []) {
            return PaymentInitiationResult::failure(implode(' ', $errors));
        }

        $amountString = Money::toGatewayString((int) $transaction->amount);
        $uuid = (string) $transaction->transaction_uuid;
        $productCode = (string) $config->merchant_id;

        // eSewa transaction_uuid allows only alphanumeric and hyphens.
        if (! preg_match('/^[A-Za-z0-9-]+$/', $uuid)) {
            return PaymentInitiationResult::failure('Invalid transaction reference format.');
        }

        $fields = [
            'amount' => $amountString,
            'tax_amount' => '0',
            'total_amount' => $amountString,
            'transaction_uuid' => $uuid,
            'product_code' => $productCode,
            'product_service_charge' => '0',
            'product_delivery_charge' => '0',
            // Path-segment transaction reference, no query strings (eSewa requirement).
            'success_url' => route('payment.esewa.success', ['transaction' => $uuid], true),
            'failure_url' => route('payment.esewa.failure', ['transaction' => $uuid], true),
            'signed_field_names' => 'total_amount,transaction_uuid,product_code',
            'signature' => $this->signRequest($amountString, $uuid, $productCode, (string) $config->secret_key),
        ];

        return PaymentInitiationResult::form($this->formUrl($config), $fields, $fields);
    }

    public function verifyCallback(array $payload, PaymentTransaction $transaction, PaymentGateway $config): PaymentVerificationResult
    {
        $data = $this->decodeCallbackData($payload);
        if ($data === null) {
            return PaymentVerificationResult::failed('Malformed callback data payload.', 'failed', false);
        }

        // Legacy eSewa v1 responses use alternate field names. Add modern aliases only
        // after decoding; HMAC is always computed over the exact signed_field_names.
        foreach (['scd' => 'product_code', 'pid' => 'transaction_uuid', 'totalAmount' => 'total_amount', 'refId' => 'ref_id'] as $legacy => $modern) {
            if (! array_key_exists($modern, $data) && array_key_exists($legacy, $data)) {
                $data[$modern] = $data[$legacy];
            }
        }

        $uuid = (string) ($data['transaction_uuid'] ?? '');
        $productCode = (string) ($data['product_code'] ?? '');
        $signature = (string) ($data['signature'] ?? '');
        $signedNames = $data['signed_field_names'] ?? '';

        if ($uuid === '' || $productCode === '' || $signature === '' || $signedNames === '') {
            return PaymentVerificationResult::failed('Missing required signed callback fields.', 'failed', false, $data);
        }

        $expectedUuid = (string) $transaction->transaction_uuid;
        if (! hash_equals($expectedUuid, $uuid)) {
            return PaymentVerificationResult::failed('Transaction reference mismatch.', 'failed', false, $data);
        }

        if (! hash_equals((string) $config->merchant_id, $productCode)) {
            return PaymentVerificationResult::failed('Merchant product code mismatch.', 'failed', false, $data);
        }

        $amountPaisa = Money::fromNumericString($data['total_amount'] ?? '');
        if ($amountPaisa === null || $amountPaisa !== (int) $transaction->amount) {
            return PaymentVerificationResult::failed(
                'Payment amount mismatch.',
                'failed',
                true,
                $data,
                $amountPaisa,
            );
        }

        // Signature check in exact signed_field_names order, constant-time comparison.
        $fieldNames = is_array($signedNames) ? $signedNames : explode(',', (string) $signedNames);
        $signedFields = array_map(fn ($field) => trim((string) $field), $fieldNames);

        // Every critical field must be covered by the HMAC; an attacker must never be
        // able to strip total_amount, transaction_uuid or product_code from signing.
        $requiredSignatures = [
            'total_amount' => ['total_amount', 'totalAmount'],
            'transaction_uuid' => ['transaction_uuid', 'pid'],
            'product_code' => ['product_code', 'scd'],
        ];
        foreach ($requiredSignatures as $acceptedNames) {
            if (array_intersect($signedFields, $acceptedNames) === []) {
                return PaymentVerificationResult::failed('Incomplete signed_field_names list.', 'failed', false, $data, $amountPaisa);
            }
        }

        $parts = [];
        foreach ($signedFields as $field) {
            if ($field === '' || ! preg_match('/^[A-Za-z_]+$/', $field) || ! array_key_exists($field, $data) || ! is_scalar($data[$field])) {
                return PaymentVerificationResult::failed('Invalid signed_field_names list.', 'failed', false, $data);
            }
            $parts[] = $field.'='.(string) $data[$field];
        }

        $expectedSignature = base64_encode(hash_hmac('sha256', implode(',', $parts), (string) $config->secret_key, true));
        if (! hash_equals($expectedSignature, $signature)) {
            return PaymentVerificationResult::failed('Invalid callback signature.', 'failed', false, $data, $amountPaisa);
        }

        $callbackStatus = strtolower((string) ($data['status'] ?? '')) === 'success'
            ? 'COMPLETE'
            : strtoupper((string) ($data['status'] ?? ''));

        // Even with a valid callback HMAC, confirm server-to-server with eSewa's status API.
        if ($callbackStatus !== 'COMPLETE') {
            if (in_array($callbackStatus, ['PENDING', 'AMBIGUOUS', 'AMBIGIOUS'], true)) {
                return PaymentVerificationResult::pending('Payment status is '.$callbackStatus.' at eSewa.', $data, true);
            }
            if ($callbackStatus === 'CANCELED' || $callbackStatus === 'CANCELLED') {
                return PaymentVerificationResult::failed('Payment cancelled.', 'cancelled', true, $data, $amountPaisa);
            }

            return PaymentVerificationResult::failed('eSewa reported payment status '.$callbackStatus.'.', 'failed', true, $data, $amountPaisa);
        }

        return $this->lookupStatus($transaction, $config, $data);
    }

    public function lookupStatus(PaymentTransaction $transaction, PaymentGateway $config, array $callbackData = []): PaymentVerificationResult
    {
        $productCode = (string) $config->merchant_id;
        $amountString = Money::toGatewayString((int) $transaction->amount);
        $uuid = (string) $transaction->transaction_uuid;

        try {
            $response = Http::timeout(15)
                ->connectTimeout(5)
                ->acceptJson()
                ->get($this->statusUrl($config), [
                    'product_code' => $productCode,
                    'total_amount' => $amountString,
                    'transaction_uuid' => $uuid,
                ]);
        } catch (ConnectionException) {
            return PaymentVerificationResult::pending('Could not reach eSewa status server. Please try checking payment status again shortly.', $callbackData);
        }

        if (! $response->successful()) {
            return PaymentVerificationResult::pending('eSewa status service returned HTTP '.$response->status().'. Payment not confirmed.', array_merge($callbackData, ['http_status' => $response->status()]));
        }

        $json = $response->json();
        if (! is_array($json) || isset($json['code']) && isset($json['error_message'])) {
            return PaymentVerificationResult::pending('eSewa status service error: '.(string) ($json['error_message'] ?? 'unavailable'), $callbackData);
        }

        $status = strtoupper((string) ($json['status'] ?? ''));
        $returnedAmountRaw = $json['total_amount'] ?? $json['totalAmount'] ?? null;
        $returnedAmountPaisa = $returnedAmountRaw !== null ? Money::fromNumericString($returnedAmountRaw) : null;

        $returnedProductCode = $json['product_code'] ?? $json['scd'] ?? null;
        if ($returnedProductCode !== null && (string) $returnedProductCode !== '' && ! hash_equals($productCode, (string) $returnedProductCode)) {
            return PaymentVerificationResult::failed('Merchant product code mismatch in eSewa status verification.', 'failed', true, array_merge($callbackData, $json), $returnedAmountPaisa);
        }

        if ($returnedAmountPaisa !== null && $returnedAmountPaisa !== (int) $transaction->amount) {
            return PaymentVerificationResult::failed('Amount mismatch in eSewa status verification.', 'failed', true, array_merge($callbackData, $json), $returnedAmountPaisa);
        }

        // Cross-check transaction UUID if echoed by status API (transaction_uuid or legacy pid).
        $returnedUuid = isset($json['transaction_uuid']) ? (string) $json['transaction_uuid'] : (isset($json['pid']) && ! isset($json['transaction_uuid']) ? (string) $json['pid'] : null);
        if ($returnedUuid !== null && $returnedUuid !== '' && ! hash_equals($uuid, $returnedUuid)) {
            return PaymentVerificationResult::failed('Transaction UUID mismatch in eSewa status verification.', 'failed', true, array_merge($callbackData, $json), $returnedAmountPaisa);
        }

        $refId = isset($json['ref_id']) ? (string) $json['ref_id'] : ($json['refId'] ?? ($callbackData['transaction_code'] ?? null));

        if ($status === 'COMPLETE') {
            // A completed payment is only trusted when eSewa echoes every identifying field.
            if ($returnedAmountPaisa === null || blank($returnedProductCode) || blank($returnedUuid)) {
                return PaymentVerificationResult::pending('eSewa confirmation was incomplete. Payment not confirmed.', $json);
            }

            return PaymentVerificationResult::paid(
                (int) $transaction->amount,
                $refId !== null ? (string) $refId : null,
                array_merge(['status' => $status], array_filter($json, fn ($k) => is_scalar($json[$k]), ARRAY_FILTER_USE_KEY)),
            );
        }

        if (in_array($status, ['PENDING', 'AMBIGUOUS', 'AMBIGIOUS'], true)) {
            return PaymentVerificationResult::pending('eSewa status is '.$status.'.', $json);
        }

        if ($status === 'CANCELED' || $status === 'CANCELLED') {
            return PaymentVerificationResult::failed('eSewa reports transaction cancelled.', 'cancelled', true, $json, $returnedAmountPaisa);
        }

        if (in_array($status, ['FULL_REFUND', 'PARTIAL_REFUND'], true)) {
            return new PaymentVerificationResult(true, 'refunded', $returnedAmountPaisa, $refId ? (string) $refId : null, 'Payment status is '.$status, true, $json);
        }

        // NOT_FOUND right after callback or unknown response: stay pending, never fail paid money prematurely.
        return PaymentVerificationResult::pending('eSewa status not yet confirmed ('.($status ?: 'unknown').').', $json);
    }

    private function decodeCallbackData(array $payload): ?array
    {
        if (isset($payload['data']) && is_string($payload['data'])) {
            $decoded = base64_decode($payload['data'], true);
            if ($decoded === false) {
                return null;
            }
            $json = json_decode($decoded, true);

            return is_array($json) ? $json : null;
        }

        if (isset($payload['transaction_uuid']) || isset($payload['pid']) || isset($payload['total_amount']) || isset($payload['totalAmount'])) {
            return $payload;
        }

        return null;
    }
}
