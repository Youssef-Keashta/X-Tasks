<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Centralizes the Sunday-through-Thursday workday rule from SRS and API > Overview and scope.
 */
final class WorkingWeek
{
    /**
     * Determine whether a date is a working day under SRS and API > Overview and scope.
     */
    public static function isWorkingDay(CarbonInterface $date): bool
    {
        return $date->dayOfWeek >= CarbonInterface::SUNDAY
            && $date->dayOfWeek <= CarbonInterface::THURSDAY;
    }

    /**
     * Return Sunday and Thursday bounds for the working week containing a date.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public static function bounds(?CarbonInterface $date = null): array
    {
        $start = CarbonImmutable::instance($date ?? now())->startOfWeek(CarbonInterface::SUNDAY);

        return ['start' => $start, 'end' => $start->addDays(4)];
    }

    /** Label a Sunday-through-Thursday week by its Thursday ISO week number. */
    public static function label(?CarbonInterface $date = null): string
    {
        $end = self::bounds($date)['end'];

        return 'W'.str_pad((string) $end->isoWeek(), 2, '0', STR_PAD_LEFT);
    }
}
