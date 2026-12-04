<?php

namespace App\Policies;

use App\Enums\ProfileRole;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Model;

/**
 * Base policy for records that belong to one distributor through a `distributor_id`
 * column, or the column a subclass names in `$ownerColumn` (X-01: a distributor never sees
 * another distributor's data).
 *
 * A distributor may view and change only their own records. An admin may view any record;
 * an admin changes records only through admin endpoints that decide that themselves.
 * A model's policy extends this one, e.g. `class CustomerPolicy extends DistributorOwnedPolicy`.
 */
abstract class DistributorOwnedPolicy
{
    /** The column holding the owning distributor's profile id. */
    protected string $ownerColumn = 'distributor_id';

    public function view(Profile $profile, Model $record): bool
    {
        return $profile->role === ProfileRole::Admin || $this->owns($profile, $record);
    }

    public function update(Profile $profile, Model $record): bool
    {
        return $this->owns($profile, $record);
    }

    protected function owns(Profile $profile, Model $record): bool
    {
        return $profile->role === ProfileRole::Distributor
            && $record->getAttribute($this->ownerColumn) === $profile->id;
    }
}
