<?php

namespace App\Enums;

/**
 * Defines supported stage heads-up intervals from SRS and API > Enums.
 */
enum HeadsUpDays: int
{
    case OneDay = 1;
    case TwoDays = 2;
    case SevenDays = 7;
}
