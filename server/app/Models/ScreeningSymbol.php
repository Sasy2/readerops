<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One symbol shown in a screening and the answer given (S-36, S-68). No correctness and no
 * outcome: the server recomputes those (S-69). Append-only (S-107).
 *
 * @property int $id
 * @property string $screening_id
 * @property int $sequence
 * @property string $phase `distance`, `practice`, `near` or `fit`
 * @property string $shown `up`, `right`, `down` or `left`
 * @property string|null $answered null when not seen
 * @property int $response_ms
 * @property Carbon $shown_at
 */
class ScreeningSymbol extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'screening_id', 'sequence', 'phase', 'level_index', 'n', 'logmar', 'eye', 'pinhole',
        'lens_power', 'shown', 'answered', 'response_ms', 'stroke_device_px', 'shown_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'level_index' => 'integer',
            'logmar' => 'decimal:2',
            'pinhole' => 'boolean',
            'lens_power' => 'decimal:2',
            'response_ms' => 'integer',
            'stroke_device_px' => 'decimal:2',
            'shown_at' => 'datetime',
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
