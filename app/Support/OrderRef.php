<?php

namespace App\Support;

/** Order references look like HB-1A2B3C. */
class OrderRef
{
    /** "hb-1a2b3c", " HB 1A2B3C ", "1a2b3c" → "HB-1A2B3C". Null if it cannot be a reference. */
    public static function clean(?string $raw): ?string
    {
        $s = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $raw));
        if (str_starts_with($s, 'HB')) {
            $s = substr($s, 2);
        }

        return preg_match('/^[A-Z0-9]{4,10}$/', $s) ? 'HB-'.$s : null;
    }
}
