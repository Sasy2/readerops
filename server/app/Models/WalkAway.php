<?php

namespace App\Models;

use Database\Factories\WalkAwayFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A customer who left because their lens power was out of stock (D-31, S-88, A-28). Only
 * App\Sales\WalkAwayRecorder writes one, against a screening the server scored walk_away.
 *
 * @property string $id
 * @property string $idempotency_key
 * @property string $screening_id
 * @property int $customer_id
 * @property string $distributor_id
 * @property string $lens_power the power the customer needed
 * @property Carbon $recorded_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class WalkAway extends Model
{
    /** @use HasFactory<WalkAwayFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'idempotency_key', 'screening_id', 'customer_id', 'distributor_id', 'lens_power', 'recorded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lens_power' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Screening, $this>
     */
    public function screening(): BelongsTo
    {
        return $this->belongsTo(Screening::class);
    }
}
