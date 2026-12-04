<?php

namespace App\Enums;

/**
 * Delivery status of one SMS (A-58): `pending` while it is being handed to the driver,
 * then `sent` or `failed`.
 */
enum SmsStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
}
