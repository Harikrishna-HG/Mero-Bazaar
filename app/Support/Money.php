<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Money values are ALWAYS stored and calculated as integer paisa (NPR 1 = 100 paisa).
 * This class never performs floating-point arithmetic.
 */
class Money
{
    public static function format(int $paisa, bool $withDecimals = true, string $symbol = 'Rs. '): string
    {
        $negative = $paisa < 0;
        $abs = $paisa === PHP_INT_MIN ? PHP_INT_MAX : abs($paisa);
        $rupees = intdiv($abs, 100);
        $paisaPart = $abs % 100;

        $digits = (string) $rupees;
        $grouped = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $digits) ?? $digits;

        $formatted = ($negative ? '-' : '').$grouped;
        if ($withDecimals) {
            $formatted .= sprintf('.%02d', $paisaPart);
        }

        return $symbol.$formatted;
    }

    /**
     * Plain decimal string for payment gateways (e.g. "110" or "110.50"), never float-formatted.
     */
    public static function toGatewayString(int $paisa): string
    {
        if ($paisa < 0) {
            throw new InvalidArgumentException('Gateway amount cannot be negative.');
        }

        $rupees = intdiv($paisa, 100);
        $remainder = $paisa % 100;

        return $remainder === 0 ? (string) $rupees : sprintf('%d.%02d', $rupees, $remainder);
    }

    public static function toInputString(int $paisa): string
    {
        $negative = $paisa < 0;
        $abs = abs($paisa);

        return ($negative ? '-' : '').intdiv($abs, 100).sprintf('.%02d', $abs % 100);
    }

    /**
     * Parse an external numeric amount in rupees (e.g. "1,000.0", 230, "110.50") into integer paisa.
     * Returns null when malformed, negative, or out of range.
     */
    public static function fromNumericString(string|int|float $value): ?int
    {
        if (is_int($value)) {
            return self::fromRupeesInteger($value);
        }

        if (is_float($value)) {
            $value = sprintf('%.2F', $value);
        }

        $normalized = str_replace([',', ' '], '', trim($value));
        if ($normalized === '' || ! preg_match('/^\d+(\.\d{1,2})?$/', $normalized)) {
            return null;
        }

        $parts = explode('.', $normalized, 2);
        $rupeePart = ltrim($parts[0], '0');
        $rupeePart = $rupeePart === '' ? '0' : $rupeePart;

        if (strlen($rupeePart) > 15) {
            return null;
        }

        $rupees = (int) $rupeePart;
        $fraction = str_pad($parts[1] ?? '0', 2, '0');

        return ($rupees * 100) + (int) $fraction;
    }

    public static function fromRupees(string $input): ?int
    {
        return self::fromNumericString($input);
    }

    private static function fromRupeesInteger(int $rupees): ?int
    {
        if ($rupees < 0 || $rupees > intdiv(PHP_INT_MAX, 100)) {
            return null;
        }

        return $rupees * 100;
    }
}
