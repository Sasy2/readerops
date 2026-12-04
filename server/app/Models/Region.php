<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An operating area distributors work in (A-01). Admins create and edit regions.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 */
class Region extends Model
{
    // X-07: creating or renaming a region is an admin change, so it goes in the audit log.
    use Auditable;

    /** @use HasFactory<RegionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'description'];
}
