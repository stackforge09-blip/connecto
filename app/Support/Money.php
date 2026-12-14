<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    /**
     * Convert rupees to integer paise.
     */
    public static function toPaise(int|float|string $rupees): int
    {
        if (is_string($rupees)) {
            $cleaned = str_replace([',', '₹', ' '], '', trim($rupees));
            if ($cleaned === '' || ! is_numeric($cleaned)) {
                throw new InvalidArgumentException("Invalid rupee amount: {$rupees}");
            }
            $rupees = (float) $cleaned;
        }

        $multiplier = function_exists('app') && app()->bound('config')
            ? (int) config('helpconnect.currency.subunit_multiplier', 100)
            : 100;

        $paise = (int) round(((float) $rupees) * $multiplier);

        if ($paise < 0) {
            throw new InvalidArgumentException('Monetary values in paise cannot be negative.');
        }

        return $paise;
    }

    /**
     * Convert integer paise to float rupees.
     */
    public static function toRupees(int $paise): float
    {
        $multiplier = function_exists('app') && app()->bound('config')
            ? (int) config('helpconnect.currency.subunit_multiplier', 100)
            : 100;

        return round($paise / $multiplier, 2);
    }

    /**
     * Format integer paise using the Indian numbering system (e.g., ₹1,25,000 or ₹99.00).
     */
    public static function formatInr(int $paise, bool $includeDecimals = false): string
    {
        $negative = $paise < 0;
        $absPaise = abs($paise);

        $rupeesPart = intdiv($absPaise, 100);
        $paisePart = $absPaise % 100;

        $formattedInteger = self::formatIndianInteger($rupeesPart);
        $symbol = function_exists('app') && app()->bound('config')
            ? (string) config('helpconnect.currency.symbol', '₹')
            : '₹';
        $prefix = ($negative ? '-' : '').$symbol;

        if ($includeDecimals || $paisePart > 0) {
            return $prefix.$formattedInteger.'.'.str_pad((string) $paisePart, 2, '0', STR_PAD_LEFT);
        }

        return $prefix.$formattedInteger;
    }

    /**
     * Group digits according to the Indian numbering system (3,2,2,...).
     */
    private static function formatIndianInteger(int $number): string
    {
        $digits = (string) $number;
        $length = strlen($digits);

        if ($length <= 3) {
            return $digits;
        }

        $lastThree = substr($digits, -3);
        $remaining = substr($digits, 0, $length - 3);
        $grouped = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);

        return $grouped.','.$lastThree;
    }
}
