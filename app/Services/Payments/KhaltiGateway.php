<?php

namespace App\Services\Payments;

use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class KhaltiGateway implements PaymentGatewayInterface
{
    public const BASE_SANDBOX = 'https://dev.khalti.com/api/v2/';

    public const BASE_LIVE = 'https://khalti.com/api/v2/';

    public function code(): string
    {
        return 'khalti';
    }

    public function supportsRefund(): bool
    {
        return true;
    }

    public function baseUrl(PaymentGateway $config): string
    {
        return $config->is_sandbox ? self::BASE_SANDBOX : self::BASE_LIVE;
    }

    public function refundBaseUrl(PaymentGateway $config): string
    {
        return $config->is_sandbox ? 'https://dev.khalti.com' : 'https://khalti.com';
    }

    public function validateConfig(PaymentGateway $config): array
    {
        $errors = [];
        if (blank($config->secret_key)) {
            $errors[] = 'Khalti secret key is required.';
        }

        return $errors;
    }

    public function initiate(PaymentTransaction $transaction, PaymentGateway $config): PaymentInitiationResult
    {
        $errors = $this->validateConfig($config);
        if ($errors !== []) {
            return PaymentInitiationResult::failure(implode(' ', $errors));
        }

        $amountPaisa = (int) $transaction->amount;
        if ($amountPaisa < 1000) {
            // Khalti minimum transaction amount is NPR 10 (1000 paisa) per KPG documentation.
            return PaymentInitiationResult::failure('Khalti payments require a minimum amount of NPR 10.');
        }

        $order = $transaction->order;
        $body = [
            'return_url' => route('payment.khalti.callback', absolute: true),
            'website_url' => rtrim((string) config('app.url'), '/'),
            'amount' => $amountPaisa,
            'purchase_order_id' => (string) $transaction->transaction_uuid,
            'purchase_order_name' => mb_substr('Mero Bazaar Order '.($order?->order_number ?? $transaction->id), 0, 99),
            'customer_info' => [
                'name' => (string) ($order?->customer_name ?? 'Customer'),
                'email' => (string) ($order?->customer_email ?? ''),
                'phone' => (string) ($order?->customer_phone ?? ''),
            ],
        ];

        try {
            $response = Http::timeout(20)
                ->connectTimeout(5)
                ->withHeaders(['Authorization' => 'Key '.$config->secret_key])
                ->acceptJson()
                ->asJson()
                ->post($this->baseUrl($config).'epayment/initiate/', $body);
        } catch (ConnectionException) {
            return PaymentInitiationResult::failure('Unable to connect to Khalti. Please try again or choose another payment method.');
        }

        $json = $response->json();
        $pidx = is_array($json) ? ($json['pidx'] ?? null) : null;
        $paymentUrl = is_array($json) ? ($json['payment_url'] ?? null) : null;

        if (! $response->successful() || ! is_string($pidx) || $pidx === '' || ! is_string($paymentUrl)) {
            $detail = is_array($json) ? ($json['detail'] ?? $json['error_key'] ?? null) : null;
            $message = is_string($detail) ? $detail : 'Khalti payment initiation failed (HTTP '.$response->status().').';

            return PaymentInitiationResult::failure($message, is_array($json) ? $this->safeResponse($json) : []);
        }

        if (! $this->isSafeKhaltiPaymentUrl($paymentUrl)) {
            return PaymentInitiationResult::failure('Khalti returned an unexpected payment URL. Transaction aborted.', $this->safeResponse($json));
        }

        return PaymentInitiationResult::redirect($paymentUrl, $this->safeResponse($json), $pidx);
    }

    public function verifyCallback(array $payload, PaymentTransaction $transaction, PaymentGateway $config): PaymentVerificationResult
    {
        // NEVER trust pidx/status/total_amount query params from browser — always call lookup API.
        // The pidx must be the one Khalti issued for this transaction: the lookup response does not
        // echo purchase_order_id, so a foreign pidx could otherwise pay for the wrong order.
        $pidx = (string) ($transaction->pidx ?? '');
        if ($pidx === '' || ! hash_equals($pidx, (string) ($payload['pidx'] ?? ''))) {
            return PaymentVerificationResult::failed('Khalti payment reference (pidx) does not match this transaction.', 'failed', false);
        }

        return $this->lookup($transaction, $config, $pidx);
    }

    public function lookupStatus(PaymentTransaction $transaction, PaymentGateway $config): PaymentVerificationResult
    {
        $pidx = (string) ($transaction->pidx ?? '');
        if ($pidx === '') {
            return PaymentVerificationResult::pending('No Khalti pidx recorded for this transaction yet.');
        }

        return $this->lookup($transaction, $config, $pidx);
    }

    public function refund(PaymentTransaction $transaction, PaymentGateway $config, int $amountPaisa, array $options = []): RefundResult
    {
        $errors = $this->validateConfig($config);
        if ($errors !== []) {
            return RefundResult::failure(implode(' ', $errors));
        }

        $transactionId = (string) ($transaction->gateway_transaction_id ?? '');
        if ($transactionId === '') {
            return RefundResult::failure('Khalti transaction_id is required before refunding. Run payment lookup first.');
        }

        if ($amountPaisa <= 0 || $amountPaisa > (int) $transaction->amount) {
            return RefundResult::failure('Invalid refund amount.');
        }

        $url = $this->refundBaseUrl($config).'/api/merchant-transaction/'.rawurlencode($transactionId).'/refund/';

        $body = [];
        $mobile = trim((string) ($options['mobile'] ?? ''));
        if ($mobile !== '') {
            $body['mobile'] = $mobile;
        }

        if ($amountPaisa < (int) $transaction->amount) {
            $body['amount'] = $amountPaisa;
        }

        // Empty body must be literal {} JSON object (not []), per Khalti refund specification.
        $jsonBody = $body === [] ? '{}' : json_encode($body, JSON_UNESCAPED_SLASHES);

        try {
            // NEVER auto-retry refund POST requests — could double-refund money.
            $response = Http::timeout(25)
                ->connectTimeout(5)
                ->withHeaders([
                    'Authorization' => 'Key '.$config->secret_key,
                    'Content-Type' => 'application/json',
                ])
                ->withBody($jsonBody, 'application/json')
                ->post($url);
        } catch (ConnectionException) {
            return RefundResult::failure('Khalti refund request timed out or could not connect. Verify in Khalti merchant portal before retrying.');
        }

        $raw = (string) $response->body();
        $json = json_decode($raw, true);
        $hasErrorKey = is_array($json) && array_key_exists('error_key', $json);

        if ($response->status() === 200 && ! $hasErrorKey) {
            $ref = is_array($json) && isset($json['transaction_id']) ? (string) $json['transaction_id'] : $transactionId;

            return RefundResult::success($ref, 'Khalti refund completed.', is_array($json) ? $json : ['raw' => substr($raw, 0, 1000)]);
        }

        $detail = is_array($json) ? ($json['detail'] ?? $json['error_key'] ?? null) : null;
        $message = is_string($detail) ? $detail : 'Khalti refund failed (HTTP '.$response->status().').';

        return RefundResult::failure($message, is_array($json) ? $json : ['raw' => substr($raw, 0, 500)]);
    }

    private function lookup(PaymentTransaction $transaction, PaymentGateway $config, string $pidx): PaymentVerificationResult
    {
        if (blank($config->secret_key)) {
            return PaymentVerificationResult::failed('Khalti gateway secret key is not configured.', 'failed');
        }

        try {
            $response = Http::timeout(15)
                ->connectTimeout(5)
                ->withHeaders(['Authorization' => 'Key '.$config->secret_key])
                ->acceptJson()
                ->asJson()
                ->post($this->baseUrl($config).'epayment/lookup/', ['pidx' => $pidx]);
        } catch (ConnectionException) {
            return PaymentVerificationResult::pending('Unable to reach Khalti lookup service. Payment status will remain pending until verified.');
        }

        $json = $response->json();

        // Khalti documents HTTP 400 for "Expired" and "User canceled" lookups, with a normal status body.
        $isStatusBody = is_array($json) && isset($json['status'], $json['pidx']);
        if (! $response->successful() && ! $isStatusBody) {
            return PaymentVerificationResult::pending('Khalti lookup returned HTTP '.$response->status().'.', ['http_status' => $response->status()]);
        }

        if (! is_array($json)) {
            return PaymentVerificationResult::pending('Unexpected response from Khalti lookup.');
        }

        if (isset($json['pidx']) && (string) $json['pidx'] !== $pidx) {
            return PaymentVerificationResult::failed('Khalti pidx mismatch in lookup response.', 'failed');
        }

        // Verify purchase_order_id belongs to this transaction when echoed.
        if (isset($json['purchase_order_id']) && $json['purchase_order_id'] !== '') {
            $poId = (string) $json['purchase_order_id'];
            $expectedTxUuid = (string) $transaction->transaction_uuid;
            if (! hash_equals($expectedTxUuid, $poId)) {
                return PaymentVerificationResult::failed('Khalti order reference (purchase_order_id) does not match this transaction.', 'failed');
            }
        }

        $totalAmount = isset($json['total_amount']) && is_numeric($json['total_amount']) ? (int) $json['total_amount'] : null;
        if ($totalAmount === null || $totalAmount !== (int) $transaction->amount) {
            return PaymentVerificationResult::failed('Khalti amount mismatch during lookup verification.', 'failed', true, $this->safeResponse($json), $totalAmount);
        }

        $status = (string) ($json['status'] ?? '');
        $refId = isset($json['transaction_id']) ? (string) $json['transaction_id'] : null;
        $rawSafe = $this->safeResponse($json);

        return match ($status) {
            'Completed' => PaymentVerificationResult::paid($totalAmount, $refId, $rawSafe),
            'Initiated', 'Pending' => PaymentVerificationResult::pending('Khalti payment status is '.$status.'.', $rawSafe),
            'User canceled' => PaymentVerificationResult::failed('Khalti payment was cancelled by the customer.', 'cancelled', true, $rawSafe, $totalAmount),
            'Expired' => PaymentVerificationResult::failed('Khalti payment session expired.', 'failed', true, $rawSafe, $totalAmount),
            'Refunded', 'Partially refunded', 'Partially Refunded' => new PaymentVerificationResult(true, 'refunded', $totalAmount, $refId, 'Khalti reports '.$status, true, $rawSafe),
            default => PaymentVerificationResult::failed('Khalti reported unverified payment status: '.$status, 'failed', true, $rawSafe, $totalAmount),
        };
    }

    private function isSafeKhaltiPaymentUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https') {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');

        return $host === 'khalti.com' || str_ends_with($host, '.khalti.com');
    }

    private function safeResponse(array $json): array
    {
        unset($json['secret_key'], $json['authorization']);

        return $json;
    }
}
