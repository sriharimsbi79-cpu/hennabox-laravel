<?php

namespace App\Support;

use App\Models\BoxSize;
use App\Models\Shade;
use App\Models\Store;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Shades, box sizes and stores shown on the website.
 *
 * Read from the database (active rows, in sort order). If the database is
 * empty or cannot be reached, the built-in lists in config/hennabox.php are
 * shown instead, so the home page never breaks.
 */
class Catalog
{
    /** @return array<int, array{id: string, note: string, hex: string}> */
    public static function shades(): array
    {
        return self::fromDatabase(
            fn () => Shade::query()->forWebsite()->get()
                ->map(fn (Shade $s) => ['id' => $s->id, 'note' => $s->note, 'hex' => $s->hex])->all(),
            config('hennabox.shades'),
        );
    }

    /** @return array<int, array{id: string, desc: string, grams: int, price: int}> */
    public static function sizes(): array
    {
        return self::fromDatabase(
            fn () => BoxSize::query()->forWebsite()->get()
                ->map(fn (BoxSize $s) => ['id' => $s->id, 'desc' => (string) $s->description, 'grams' => $s->grams, 'price' => $s->price])->all(),
            config('hennabox.sizes'),
        );
    }

    /** @return array<int, array{slug: string, name: string, address: string, town: string, pincode: string, maps_url: ?string}> */
    public static function stores(): array
    {
        return self::fromDatabase(
            fn () => Store::query()->forWebsite()->get()
                ->map(fn (Store $s) => [
                    'slug' => $s->id, 'name' => $s->name, 'address' => $s->address,
                    'town' => $s->town, 'pincode' => $s->pincode, 'maps_url' => $s->maps_url,
                ])->all(),
            array_map(fn ($s) => $s + ['town' => config('hennabox.town')], config('hennabox.stores')),
        );
    }

    /** Rows from the database, or the fallback list when there are none or the query fails. */
    private static function fromDatabase(callable $query, array $fallback): array
    {
        try {
            $rows = $query();
        } catch (Throwable $e) {
            Log::warning('Catalog: database not available, showing built-in list. '.$e->getMessage());

            return $fallback;
        }

        return $rows === [] ? $fallback : $rows;
    }

    /** Google Maps link for a store: its saved link, else a search by name and address. */
    public static function mapsUrl(array $store): string
    {
        if (! empty($store['maps_url'])) {
            return $store['maps_url'];
        }

        $town = $store['town'] ?? config('hennabox.town');
        $query = sprintf('%s, %s, %s %s', $store['name'], $store['address'], $town, $store['pincode']);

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
