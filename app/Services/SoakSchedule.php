<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use RuntimeException;

/**
 * When to soak and when the box is ready. Same rules as the old app
 * (src/lib/soak.ts, scheduleFor):
 *
 * - The store sees a new order 30 minutes after it is placed. Before 6 AM
 *   that becomes 6 AM; after 9 PM, 6 AM the next day.
 * - Soaking starts on the hour, between 6 AM and 9 PM, not before the store sees the order.
 * - Ready time = soak start + the hours the customer chose (5–10), on the hour, between 6 AM and 9 PM.
 * - The earliest ready time that fits is used.
 * - Collect by = soak start + 12 hours (after that the paste is over-soaked).
 */
class SoakSchedule
{
    /** @return array{soak_start: CarbonImmutable, pickup_at: CarbonImmutable, use_by: CarbonImmutable} */
    public static function for(CarbonInterface $orderedAt, int $soakHours): array
    {
        if (! in_array($soakHours, config('hennabox.soak_choices'), true)) {
            throw new RuntimeException("Soak time must be one of the choices, not {$soakHours} hours.");
        }

        $open = (int) config('hennabox.store_open');
        $close = (int) config('hennabox.store_close');
        $ordered = CarbonImmutable::instance($orderedAt)->setTimezone(config('app.timezone'));
        $ready = self::readyToSoak($ordered);

        for ($d = 0; $d <= 2; $d++) {
            $day = $ordered->startOfDay()->addDays($d);
            for ($h = $open; $h <= $close; $h++) {
                $pickup = $day->setTime($h, 0);
                $soakStart = $pickup->subHours($soakHours);
                if ($soakStart->gte($ready) && $soakStart->hour >= $open && $soakStart->hour <= $close) {
                    return [
                        'soak_start' => $soakStart,
                        'pickup_at' => $pickup,
                        'use_by' => $soakStart->addHours((int) config('hennabox.max_soak_hours')),
                    ];
                }
            }
        }

        throw new RuntimeException('No soak schedule found.'); // cannot happen with 6 AM – 9 PM hours
    }

    /** Ready times for every soak choice, for the order page. @return array<int, array> */
    public static function all(CarbonInterface $orderedAt): array
    {
        $out = [];
        foreach (config('hennabox.soak_choices') as $h) {
            $out[$h] = self::for($orderedAt, $h);
        }

        return $out;
    }

    /** Earliest moment the store can start soaking. */
    public static function readyToSoak(CarbonImmutable $orderedAt): CarbonImmutable
    {
        $t = $orderedAt->addMinutes((int) config('hennabox.buffer_minutes'));
        $open = $t->setTime((int) config('hennabox.store_open'), 0);
        $close = $t->setTime((int) config('hennabox.store_close'), 0);

        if ($t->lt($open)) {
            return $open;
        }
        if ($t->gt($close)) {
            return $t->addDay()->setTime((int) config('hennabox.store_open'), 0);
        }

        return $t;
    }
}
