<?php

namespace Tests\Fixtures;

use App\Policies\DistributorOwnedPolicy;

/**
 * How a real model's policy uses the base policy: extend it, nothing else.
 */
class OwnedRecordPolicy extends DistributorOwnedPolicy {}
