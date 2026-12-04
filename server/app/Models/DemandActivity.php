<?php

namespace App\Models;

use Database\Factories\DemandActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An outreach activity an admin logged to build demand (A-37). Admin-only: it belongs to no
 * distributor, so it has no ownership policy.
 *
 * @property int $id
 * @property Carbon $activity_date
 * @property string $area
 * @property int $people_reached
 * @property string $logged_by
 */
class DemandActivity extends Model
{
    /** @use HasFactory<DemandActivityFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['activity_date', 'area', 'people_reached', 'logged_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'people_reached' => 'integer',
        ];
    }
}
