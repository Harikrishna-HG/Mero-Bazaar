<?php

namespace App\Support;

class Nepal
{
    /**
     * Validation regex for Nepali mobile numbers (98/97/96 followed by 8 digits, optional +977/977/0 prefix).
     */
    public static function mobilePhoneRegex(): string
    {
        return '/^(?:\+977|977|0)?9[678]\d{8}$/';
    }

    public static function formatPhone(?string $phone): string
    {
        if (! $phone) {
            return '';
        }

        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            return '+977 '.$digits;
        }

        return $phone;
    }
}
