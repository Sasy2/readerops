<?php

namespace App\Enums;

/**
 * A-45, A-47: a referral is open until an admin closes it with what happened.
 */
enum ReferralStatus: string
{
    case Open = 'open';
    case Completed = 'completed';
    case Declined = 'declined';
    case Unreachable = 'unreachable';

    /**
     * The statuses an admin may close a referral with (A-47).
     *
     * @return list<self>
     */
    public static function closing(): array
    {
        return [self::Completed, self::Declined, self::Unreachable];
    }
}
