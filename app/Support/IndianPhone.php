<?php

namespace App\Support;

use InvalidArgumentException;

final class IndianPhone
{
    /**
     * Normalize an Indian mobile number to E.164 format (+91XXXXXXXXXX).
     */
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        $hasConfig = function_exists('app') && app()->bound('config');
        $regex = $hasConfig
            ? (string) config('helpconnect.phone.mobile_regex', '/^[6-9]\d{9}$/')
            : '/^[6-9]\d{9}$/';
        if (! preg_match($regex, $digits)) {
            throw new InvalidArgumentException("Invalid Indian mobile number: {$phone}");
        }

        $prefix = $hasConfig
            ? (string) config('helpconnect.phone.country_calling_code', '+91')
            : '+91';

        return $prefix.$digits;
    }

    /**
     * Check whether a string is a valid Indian mobile number.
     */
    public static function isValid(?string $phone): bool
    {
        if ($phone === null || trim($phone) === '') {
            return false;
        }

        try {
            self::normalize($phone);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Extract the 10-digit national mobile number.
     */
    public static function nationalNumber(string $phone): string
    {
        return substr(self::normalize($phone), -10);
    }

    /**
     * Format an Indian mobile number for display (+91 XXXXX XXXXX).
     */
    public static function formatDisplay(string $phone): string
    {
        $national = self::nationalNumber($phone);

        return '+91 '.substr($national, 0, 5).' '.substr($national, 5, 5);
    }
}
