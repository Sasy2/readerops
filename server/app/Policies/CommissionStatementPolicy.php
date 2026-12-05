<?php

namespace App\Policies;

/**
 * X-01: a distributor sees only their own commission statements; an admin sees any.
 * Found by Laravel's policy discovery for App\Models\CommissionStatement.
 */
class CommissionStatementPolicy extends DistributorOwnedPolicy {}
