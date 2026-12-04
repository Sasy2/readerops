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
}
