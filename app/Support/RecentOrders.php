<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * The customer's last orders and phone number, remembered in this browser
 * (like the old app's hb_orders / hb_phone in localStorage).
 *
 * Kept in an encrypted cookie for a year, so a guest can come back and track
 * without typing the reference again, and so these orders can be added to
 * the account when the customer signs in.
 */
class RecentOrders
{
    public const COOKIE = 'hb_recent';

    public const MAX = 5;

    private const MINUTES = 60 * 24 * 365;

    /** @return array{phone: ?string, refs: list<string>} */
    public static function get(Request $request): array
    {
        $data = json_decode((string) $request->cookie(self::COOKIE), true);
        $phone = is_array($data) ? Phone::clean($data['phone'] ?? null) : null;
        $refs = is_array($data) && is_array($data['refs'] ?? null) ? $data['refs'] : [];
        $refs = array_values(array_filter(array_map(fn ($r) => is_string($r) ? OrderRef::clean($r) : null, $refs)));

        return ['phone' => $phone, 'refs' => array_slice(array_unique($refs), 0, self::MAX)];
    }

    /** Put this order first in the list and remember its phone. */
    public static function remember(Request $request, string $ref, string $phone): void
    {
        $current = self::get($request);
        $refs = array_slice(array_values(array_unique([$ref, ...$current['refs']])), 0, self::MAX);

        Cookie::queue(self::COOKIE, json_encode(['phone' => $phone, 'refs' => $refs]), self::MINUTES);
    }

    public static function forget(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE));
    }
}
