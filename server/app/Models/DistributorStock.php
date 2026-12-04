<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\DistributorStockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The pairs of one lens power a distributor holds (A-23). Change the quantity only through
 * App\Stock\StockLedger, which records the movement.
 *
 * @property int $id
 * @property string $distributor_id
 * @property string $lens_power dioptres, two decimals, e.g. "2.25"
 * @property int $quantity
 * @property-read Profile $distributor
 */
class DistributorStock extends Model
{
    use Auditable;

    /** @use HasFactory<DistributorStockFactory> */
    use HasFactory;

    protected $table = 'distributor_stock';

    /**
     * @var list<string>
     */
    protected $fillable = ['distributor_id', 'lens_power', 'quantity'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'quantity' => 0,
    ];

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
