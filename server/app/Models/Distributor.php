<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\DistributorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Where a distributor works and when they were trained (A-01, A-03). The key is their profile
 * id; the login, name, phone and status live on the profile.
 *
 * @property string $profile_id
 * @property int|null $region_id
 * @property string|null $community
 * @property Carbon|null $trained_on
 * @property-read Profile $profile
 * @property-read Region|null $region
 */
class Distributor extends Model
{
    use Auditable;

    /** @use HasFactory<DistributorFactory> */
    use HasFactory;

    protected $primaryKey = 'profile_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = ['profile_id', 'region_id', 'community', 'trained_on'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trained_on' => 'date',
        ];
    }

    /**
     * A-04: a distributor may screen only once an admin has recorded their training.
     * TODO(#31): the screening sync must refuse screenings from a distributor who cannot.
     */
    public function canScreen(): bool
    {
        return $this->trained_on !== null;
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_id');
    }

    /**
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
