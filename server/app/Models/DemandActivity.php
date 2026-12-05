<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\DemandActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An outreach activity an admin logged (A-37). Auditable, like the other admin records.
 *
 * @property int $id
 * @property Carbon $held_on
 * @property int|null $region_id
 * @property string $area
 * @property int $people_reached an estimate
 * @property string|null $description
 * @property string|null $recorded_by the admin who logged it
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class DemandActivity extends Model
{
    use Auditable;

    /** @use HasFactory<DemandActivityFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['held_on', 'region_id', 'area', 'people_reached', 'description', 'recorded_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'held_on' => 'date',
            'people_reached' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
