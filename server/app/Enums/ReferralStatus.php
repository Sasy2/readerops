<?php

namespace App\Enums;

/**
 * A-45, A-47, D-35: a referral is open until an admin, or the distributor it is assigned to,
 * closes it with what happened.
 */
enum ReferralStatus: string
{
    case Open = 'open';
    case Completed = 'completed';
    case Declined = 'declined';
    case Unreachable = 'unreachable';

    /**
     * The statuses a referral may be closed with (A-47, D-35).
     *
     * @return list<self>
     */
    public static function closing(): array
    {
        return [self::Completed, self::Declined, self::Unreachable];
    }
}
