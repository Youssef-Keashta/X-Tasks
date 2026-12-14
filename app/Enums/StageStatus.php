<?php

namespace App\Enums;

/**
 * Defines stage lifecycle values from SRS and API > Enums.
 */
enum StageStatus: string
{
    case Waiting = 'waiting';
    case UpNext = 'up_next';
    case InProgress = 'in_progress';
    case Done = 'done';
}
