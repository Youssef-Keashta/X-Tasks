<?php

namespace App\Enums;

/**
 * Defines single and staged task types from SRS and API > Enums.
 */
enum TaskType: string
{
    case Single = 'single';
    case Staged = 'staged';
}
