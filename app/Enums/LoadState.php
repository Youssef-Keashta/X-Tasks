<?php

namespace App\Enums;

/**
 * Defines calculated workload labels from SRS and API > Enums.
 */
enum LoadState: string
{
    case Available = 'available';
    case Busy = 'busy';
    case Full = 'full';
    case OutOfOffice = 'out_of_office';
}
