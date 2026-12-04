<?php

namespace App\Policies;

/**
 * X-01: a distributor sees only their own stock requests; an admin sees any.
 * Found by Laravel's policy discovery for App\Models\StockRequest.
 */
class StockRequestPolicy extends DistributorOwnedPolicy {}
