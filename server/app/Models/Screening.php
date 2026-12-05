<?php

namespace App\Models;

use App\Enums\ScreeningOutcome;
use Database\Factories\ScreeningFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One screening, as the phone observed it, with the outcome the server decided (S-69).
 * Append-only (S-107): the database refuses any change or delete.
 *
 * @property string $id
 * @property string $idempotency_key
 * @property int $customer_id
 * @property string $distributor_id
 * @property string $protocol_version
 * @property array<string, mixed>|null $calibration
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property ScreeningOutcome|null $provisional_outcome
 * @property ScreeningOutcome $outcome
 * @property string $outcome_reason
 * @property string|null $fit_power the power the server's fit check confirmed, for a BUY
 * @property Carbon $created_at
 */
class Screening extends Model
{
    /** @use HasFactory<ScreeningFactory> */
    use HasFactory;

    use HasUuids;

    const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id', 'idempotency_key', 'customer_id', 'distributor_id', 'protocol_version', 'calibration',
        'started_at', 'ended_at', 'step_times', 'brightness_confirmed', 'ambient_lux',
        'distance_string_confirmed', 'near_string_confirmed', 'red_flag_answers', 'fit_attempts',
        'recommended_power', 'chosen_power', 'provisional_ladder', 'provisional_outcome',
        'provisional_reason', 'outcome', 'outcome_reason', 'fit_power',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'calibration' => 'array',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'step_times' => 'array',
            'brightness_confirmed' => 'boolean',
            'ambient_lux' => 'integer',
            'distance_string_confirmed' => 'boolean',
            'near_string_confirmed' => 'boolean',
            'red_flag_answers' => 'array',
            'fit_attempts' => 'array',
            'recommended_power' => 'decimal:2',
            'chosen_power' => 'decimal:2',
            'provisional_ladder' => 'array',
            'provisional_outcome' => ScreeningOutcome::class,
            'outcome' => ScreeningOutcome::class,
            'fit_power' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'distributor_id');
    }

    /**
     * @return HasMany<ScreeningSymbol, $this>
     */
    public function symbols(): HasMany
    {
        return $this->hasMany(ScreeningSymbol::class)->orderBy('sequence');
    }

    /**
     * S-108 to S-116: what the integrity checks raised about this screening.
     *
     * @return HasMany<QualityFlag, $this>
     */
    public function qualityFlags(): HasMany
    {
        return $this->hasMany(QualityFlag::class)->orderBy('id');
    }
}
