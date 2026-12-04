<?php

namespace App\Policies;

/**
 * X-01: a distributor sees the details and history only of customers they registered; an
 * admin sees any. Found by Laravel's policy discovery for App\Models\Customer.
 *
 * D-40 lets any distributor serve a returning customer: the lookup gives them what screening
 * needs (see CustomerResource), never the name or this history.
 */
class CustomerPolicy extends DistributorOwnedPolicy {}
