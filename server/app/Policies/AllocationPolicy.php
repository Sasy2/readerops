<?php

namespace App\Policies;

/**
 * X-01: a distributor sees and confirms only their own allocations; an admin sees any.
 * Found by Laravel's policy discovery for App\Models\Allocation.
 */
class AllocationPolicy extends DistributorOwnedPolicy {}
