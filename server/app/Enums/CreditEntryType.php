<?php

namespace App\Enums;

/**
 * Why a distributor's balance changed (credit_entries.type).
 */
enum CreditEntryType: string
{
    /** A-60: a confirmed allocation, received pairs × unit cost. Adds to the balance. */
    case Charge = 'charge';

    /** A-62: cash handed to an admin in person. Lowers the balance. */
    case Repayment = 'repayment';

    /** A-66: stock returned to the store, at the unit cost it was charged at. Lowers the balance. */
    case ReturnCredit = 'return_credit';
}
