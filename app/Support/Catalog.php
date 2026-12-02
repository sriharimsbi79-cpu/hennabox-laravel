<?php

namespace App\Support;

/**
 * Shades, box sizes and stores shown on the website.
 *
 * Phase 0: read from config/hennabox.php.
 * Phase 1: read active rows from the database (in sort order), falling back
 * to the config lists when the database is empty or cannot be reached.
 */
class Catalog
{
    /** @return array<int, array{id: string, note: string, hex: string}> */
    public static function shades(): array
    {
        return config('hennabox.shades');
    }

    /** @return array<int, array{id: string, desc: string, grams: int, price: int}> */
    public static function sizes(): array
    {
        return config('hennabox.sizes');
    }

    /** @return array<int, array{slug: string, name: string, address: string, pincode: string, maps_url: ?string}> */
    public static function stores(): array
    {
        return config('hennabox.stores');
    }

    /** Google Maps link for a store: its saved link, else a search by name and address. */
    public static function mapsUrl(array $store): string
    {
        if (! empty($store['maps_url'])) {
            return $store['maps_url'];
        }

        $query = sprintf('%s, %s, %s %s', $store['name'], $store['address'], config('hennabox.town'), $store['pincode']);

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query);
    }

    /** "₹1,549" style price, Indian digit grouping. */
    public static function rupees(int|float $amount): string
    {
        $n = (string) (int) round($amount);
        $last3 = substr($n, -3);
        $rest = substr($n, 0, -3);
        if ($rest !== '' && $rest !== false) {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);

            return '₹'.$rest.','.$last3;
        }

        return '₹'.$last3;
    }

    /** "6 AM", "9 PM" from a 24 h hour. */
    public static function hourLabel(int $hour): string
    {
        $h = $hour % 12 === 0 ? 12 : $hour % 12;

        return $h.' '.($hour < 12 ? 'AM' : 'PM');
    }

    /** WhatsApp chat link with a ready message. */
    public static function whatsappUrl(string $message): string
    {
        return 'https://wa.me/'.config('hennabox.whatsapp').'?text='.rawurlencode($message);
    }
}
