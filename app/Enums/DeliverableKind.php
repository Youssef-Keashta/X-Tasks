<?php

namespace App\Enums;

/**
 * Defines stage deliverable kinds from SRS and API > Enums.
 */
enum DeliverableKind: string
{
    case File = 'file';
    case Link = 'link';
}
