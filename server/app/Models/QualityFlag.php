<?php

namespace App\Models;

use App\Enums\QualityFlagType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Something about a screening or a distributor for an admin to look at (S-108 to S-116,
 * A-38 to A-43). Raised by App\Screening\IntegrityChecks when a screening is stored, and by
 * `php artisan integrity:check-distributors`.
 *
 * @property int $id
 * @property string $distributor_id
 * @property string|null $screening_id
 * @property QualityFlagType $type
 * @property array<string, mixed>|null $detail
 * @property Carbon $created_at
 */
class QualityFlag extends Model
{
    const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['distributor_id', 'screening_id', 'type', 'detail'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => QualityFlagType::class,
            'detail' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'distributor_id');
    }

    /**
     * @return BelongsTo<Screening, $this>
     */
    public function screening(): BelongsTo
    {
        return $this->belongsTo(Screening::class);
    }
}
