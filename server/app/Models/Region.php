<?php

namespace App\Models;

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
    // TODO(#18): add Auditable once #18 merges
    /** @use HasFactory<RegionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'description'];
}
