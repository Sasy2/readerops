<?php

namespace App\Enums;

/**
 * D-37: the kinds of record the phone queues offline and sends in one sync.
 */
enum SyncRecordType: string
{
    case Customer = 'customer';
    case Screening = 'screening';
    case Sale = 'sale';

    /** D-31, S-88 */
    case WalkAway = 'walk_away';
}
