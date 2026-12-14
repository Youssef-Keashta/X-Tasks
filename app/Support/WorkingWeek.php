<?php

namespace App\Support;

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
}
