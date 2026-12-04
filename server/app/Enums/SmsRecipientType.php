<?php

namespace App\Enums;

/**
 * Who an SMS goes to. With the recipient id it identifies the person without storing or
 * logging their phone number (X-14).
 */
enum SmsRecipientType: string
{
    case Customer = 'customer';
    case Distributor = 'distributor';
}
