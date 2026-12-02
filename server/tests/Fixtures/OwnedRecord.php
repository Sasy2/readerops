<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * Test-only stand-in for a record a distributor owns (a customer, a screening, a sale).
 * Its table is created by the test that uses it.
 */
class OwnedRecord extends Model
{
    protected $guarded = [];
}
