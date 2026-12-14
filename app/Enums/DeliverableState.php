<?php

namespace App\Enums;

/**
 * Defines calculated stage deliverable states from SRS and API > Enums.
 */
enum DeliverableState: string
{
    case Waiting = 'waiting';
    case InProgress = 'in_progress';
    case Ready = 'ready';
}
