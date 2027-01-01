<?php

namespace App\Services;

class PhoneNormalizer
{
    /**
     * Normalize Malaysian phone numbers (e.g. 019-574 1792, 011-36569017) to 60xxxxxxxxx.
     */
    public static function toE164(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', trim($raw));
        if ($digits === '' || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '60')) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            return '6' . $digits;
        }

        return '60' . $digits;
    }

    /**
     * Mask phone number for display before OTP verification (e.g. 6019****792).
     */
    public static function mask(?string $phone): string
    {
        if (! $phone || strlen($phone) < 7) {
            return '****';
        }

        return substr($phone, 0, 4) . str_repeat('*', max(3, strlen($phone) - 7)) . substr($phone, -3);
    }
}
