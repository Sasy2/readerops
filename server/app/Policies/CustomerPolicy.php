<?php

namespace App\Policies;

/**
 * X-01: a distributor sees the details and history only of customers they registered; an
 * admin sees any. Found by Laravel's policy discovery for App\Models\Customer.
 *
 * D-40 lets any distributor serve a returning customer, but that only gives them the
 * customer's id (see CustomerController::lookup), never these details.
 */
class CustomerPolicy extends DistributorOwnedPolicy {}
