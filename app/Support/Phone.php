<?php

namespace App\Support;

/** Indian mobile numbers, same rules as the old app (src/lib/order.ts). */
class Phone
{
    /**
     * "+91 98765 43210", "098765 43210", "9876543210" → "9876543210".
     * Null when it is not a valid 10-digit Indian mobile (starts 6–9).
     */
    public static function clean(?string $raw): ?string
    {
        $d = preg_replace('/\D/', '', (string) $raw);
        if (strlen($d) === 12 && str_starts_with($d, '91')) {
            $d = substr($d, 2);
        }
        if (strlen($d) === 11 && str_starts_with($d, '0')) {
            $d = substr($d, 1);
        }

        return preg_match('/^[6-9]\d{9}$/', $d) ? $d : null;
    }

    /** "9876543210" → "+91 98765 43210" */
    public static function pretty(string $digits): string
    {
        return '+91 '.substr($digits, 0, 5).' '.substr($digits, 5);
    }
}
