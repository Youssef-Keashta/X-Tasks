<?php

namespace App\Enums;

/**
 * Defines task priority values from SRS and API > Enums.
 */
enum Priority: string
{
    case Urgent = 'urgent';
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';
}
