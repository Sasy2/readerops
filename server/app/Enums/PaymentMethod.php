<?php

namespace App\Enums;

/**
 * D-30: how the customer paid for a sale.
 */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case MobileMoney = 'mobile_money';
}
