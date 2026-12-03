<?php

namespace Tests\Feature;

use App\Services\SoakSchedule;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/** Same cases as the old app's scheduleFor (src/lib/soak.ts). */
class SoakScheduleTest extends TestCase
{
    private function at(string $t): CarbonImmutable
    {
        return CarbonImmutable::parse($t, 'Asia/Kolkata');
    }

    private function assertSchedule(string $ordered, int $hours, string $soak, string $pickup, string $useBy): void
    {
        $s = SoakSchedule::for($this->at($ordered), $hours);
        $this->assertSame($soak, $s['soak_start']->format('Y-m-d H:i'), 'soak start');
        $this->assertSame($pickup, $s['pickup_at']->format('Y-m-d H:i'), 'pickup');
        $this->assertSame($useBy, $s['use_by']->format('Y-m-d H:i'), 'collect by');
    }

    public function test_daytime_order(): void
    {
        // Store sees it 10:30, soaking starts on the next hour.
        $this->assertSchedule('2026-12-03 10:00', 6, '2026-12-03 11:00', '2026-12-03 17:00', '2026-12-03 23:00');
        $this->assertSchedule('2026-12-03 10:30', 5, '2026-12-03 11:00', '2026-12-03 16:00', '2026-12-03 23:00');
        $this->assertSchedule('2026-12-03 10:31', 5, '2026-12-03 12:00', '2026-12-03 17:00', '2026-12-04 00:00');
    }

    public function test_early_morning_waits_for_opening(): void
    {
        $this->assertSchedule('2026-12-03 03:00', 8, '2026-12-03 06:00', '2026-12-03 14:00', '2026-12-03 18:00');
    }

    public function test_late_evening_moves_to_next_morning(): void
    {
        // Seen after 9 PM: next day 6 AM.
        $this->assertSchedule('2026-12-03 20:40', 5, '2026-12-04 06:00', '2026-12-04 11:00', '2026-12-04 18:00');
        // Seen 8:50 PM: a 9 PM start would be ready at 2 AM, outside store hours, so 6 AM next day.
        $this->assertSchedule('2026-12-03 20:20', 5, '2026-12-04 06:00', '2026-12-04 11:00', '2026-12-04 18:00');
        // A 10-hour soak can start at 9 PM and be ready at 7 AM.
        $this->assertSchedule('2026-12-03 20:20', 10, '2026-12-03 21:00', '2026-12-04 07:00', '2026-12-04 09:00');
    }

    public function test_overnight_soak_ready_at_opening(): void
    {
        // A 10-hour soak started at 8 PM is ready at 6 AM.
        $this->assertSchedule('2026-12-03 14:20', 10, '2026-12-03 20:00', '2026-12-04 06:00', '2026-12-04 08:00');
        $this->assertSchedule('2026-12-03 13:00', 9, '2026-12-03 21:00', '2026-12-04 06:00', '2026-12-04 09:00');
    }

    public function test_all_choices_and_bad_choice(): void
    {
        $all = SoakSchedule::all($this->at('2026-12-03 10:00'));
        $this->assertSame([5, 6, 7, 8, 9, 10], array_keys($all));
        $this->assertSame('2026-12-03 21:00', $all[10]['pickup_at']->format('Y-m-d H:i'));

        $this->expectException(\RuntimeException::class);
        SoakSchedule::for($this->at('2026-12-03 10:00'), 4);
    }
}
