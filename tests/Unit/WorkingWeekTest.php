<?php

namespace Tests\Unit;

use App\Support\WorkingWeek;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks the centralized Sunday-through-Thursday calendar rule from SRS and API > Overview and scope.
 */
class WorkingWeekTest extends TestCase
{
    /**
     * Verify every weekday and weekend boundary used by WorkingWeek.
     */
    #[DataProvider('datesByWorkingDay')]
    public function test_it_classifies_sunday_through_thursday_as_workdays(string $date, bool $expected): void
    {
        self::assertSame($expected, WorkingWeek::isWorkingDay(CarbonImmutable::parse($date)));
    }

    /**
     * Provide dates covering both ends of the workweek and weekend.
     *
     * @return array<string, array{string, bool}>
     */
    public static function datesByWorkingDay(): array
    {
        return [
            'Sunday' => ['2026-12-13', true],
            'Thursday' => ['2026-12-17', true],
            'Friday' => ['2026-12-18', false],
            'Saturday' => ['2026-12-19', false],
        ];
    }
}
