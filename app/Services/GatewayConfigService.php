<?php

namespace App\Services;

use App\Models\PaymentGateway;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GatewayConfigService
{
    public function __construct(private PaymentManager $paymentManager) {}

    /**
     * Update payment gateway configuration. Secret keys are encrypted at rest and never
     * logged or echoed back. Blank secret_key preserves the previously stored secret.
     */
    public function update(PaymentGateway $gateway, array $data, User $actor): PaymentGateway
    {
        if (! $actor->isSuperAdmin()) {
            abort(403);
        }

        $secretProvided = isset($data['secret_key']) && is_string($data['secret_key']) && trim($data['secret_key']) !== '';
        $isEnabled = $this->toBoolean($data['is_enabled'] ?? false);
        $isSandbox = $this->toBoolean($data['is_sandbox'] ?? true);
        $isDefault = $this->toBoolean($data['is_default'] ?? false);

        // Clone keeps the existing encrypted-at-rest secret intact for config validation;
        // assigning a raw string to a fresh encrypted-cast model would fail decryption.
        $candidate = clone $gateway;
        $candidate->forceFill([
            'name' => $data['name'] ?? $gateway->name,
            'description' => $data['description'] ?? $gateway->description,
            'is_enabled' => $isEnabled,
            'is_sandbox' => $isSandbox,
            'is_default' => $isDefault,
            'display_order' => (int) ($data['display_order'] ?? $gateway->display_order),
            'merchant_id' => isset($data['merchant_id'])
                ? (trim((string) $data['merchant_id']) !== '' ? trim((string) $data['merchant_id']) : null)
                : $gateway->merchant_id,
            'public_key' => array_key_exists('public_key', $data) ? $data['public_key'] : $gateway->public_key,
            'extra_config' => $this->cleanExtraConfig($data['extra_config'] ?? $gateway->extra_config ?? []),
        ]);
        if ($secretProvided) {
            $candidate->secret_key = trim($data['secret_key']);
        }

        $errors = $this->paymentManager->gateway($gateway->code)->validateConfig($candidate);
        if ($isEnabled && $errors !== []) {
            throw ValidationException::withMessages([
                'is_enabled' => 'Cannot enable '.$gateway->name.': '.implode(' ', $errors),
            ]);
        }

        if ($isDefault && ! $isEnabled) {
            throw ValidationException::withMessages([
                'is_default' => 'Only an enabled gateway can be set as the default payment method.',
            ]);
        }

        return DB::transaction(function () use ($gateway, $data, $actor, $candidate, $secretProvided, $isEnabled, $isDefault): PaymentGateway {
            $isDefault = $isEnabled && $isDefault;

            if ($isDefault) {
                PaymentGateway::where('id', '!=', $gateway->id)->update(['is_default' => false]);
            }

            $gateway->fill([
                'name' => $candidate->name,
                'description' => $candidate->description,
                'is_enabled' => $isEnabled,
                'is_sandbox' => $candidate->is_sandbox,
                'is_default' => $isDefault,
                'display_order' => (int) ($data['display_order'] ?? $gateway->display_order),
                'merchant_id' => $candidate->merchant_id,
                'public_key' => $candidate->public_key,
                'extra_config' => $candidate->extra_config,
                'last_updated_by' => $actor->id,
            ]);

            if ($secretProvided) {
                $gateway->secret_key = trim($data['secret_key']);
            }

            $gateway->save();

            // If disabled and it was default, clear default flag.
            if (! $isEnabled && $gateway->is_default) {
                $gateway->forceFill(['is_default' => false])->save();
            }

            log_activity('payment_gateway.updated', $gateway, 'Payment gateway configuration updated', [
                'code' => $gateway->code,
                'is_enabled' => $isEnabled,
                'is_sandbox' => $candidate->is_sandbox,
                'is_default' => $isDefault,
                'merchant_id' => $gateway->merchant_id,
                'secret_changed' => $secretProvided,
            ]);

            return $gateway->fresh();
        });
    }

    public function isConfigured(PaymentGateway $gateway): bool
    {
        return $this->paymentManager->gateway($gateway->code)->validateConfig($gateway) === [];
    }

    private function toBoolean(mixed $value): bool
    {
        if (is_string($value)) {
            return filter_var(trim($value), FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) $value;
    }

    private function cleanExtraConfig(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $key => $value) {
            $lower = strtolower((string) $key);
            if (str_contains($lower, 'secret') || str_contains($lower, 'password') || str_contains($lower, 'token') || str_contains($lower, 'private')) {
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $clean[(string) $key] = is_string($value) ? mb_substr($value, 0, 1000) : $value;
            }
        }

        return $clean;
    }
}
