<?php

namespace Tests\Fixtures;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Test-only stand-in for a model that uses the Auditable trait. Its table is created by
 * the test that uses it.
 */
class AuditedRecord extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $hidden = ['secret'];
}
