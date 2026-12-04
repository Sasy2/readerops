<?php

namespace App\Enums;

/**
 * A-20: an allocation stays pending until the distributor confirms what arrived (D-23).
 */
enum AllocationStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
}
