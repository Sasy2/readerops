<?php

namespace App\Models;

use Database\Factories\StockRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * D-24: a distributor's request for more pairs of one lens power. Owned by the distributor
 * (App\Policies\StockRequestPolicy).
 *
 * @property int $id
 * @property string $distributor_id
 * @property string $lens_power dioptres, two decimals, e.g. "2.25"
 * @property int $quantity
 * @property string|null $note
 * @property-read Profile $distributor
 */
class StockRequest extends Model
{
    /** @use HasFactory<StockRequestFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['distributor_id', 'lens_power', 'quantity', 'note'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lens_power' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'distributor_id');
    }
}
