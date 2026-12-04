<?php

namespace App\Policies;

/**
 * D-34, X-01: a distributor sees and records the outcome of only the referrals assigned to
 * them, not the ones raised from their own screenings. An admin sees any.
 * Found by Laravel's policy discovery for App\Models\Referral.
 */
class ReferralPolicy extends DistributorOwnedPolicy
{
    protected string $ownerColumn = 'assigned_to';
}
