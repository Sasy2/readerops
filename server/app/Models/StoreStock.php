<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\StoreStockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The pairs of one lens power held in Eyecon's own store (A-18), and the low-stock threshold
 * for that power (A-24). Change the quantity only through App\Stock\StockLedger, which records
 * the movement.
 *
 * @property int $id
 * @property string $lens_power dioptres, two decimals, e.g. "2.25"
 * @property int $quantity
 * @property int|null $low_stock_threshold
 */
class StoreStock extends Model
{
    use Auditable;

    /** @use HasFactory<StoreStockFactory> */
    use HasFactory;

    protected $table = 'store_stock';

    /**
     * @var list<string>
     */
    protected $fillable = ['lens_power', 'quantity', 'low_stock_threshold'];

    /**
     * A new power starts empty, matching the column default.
     *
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
            'low_stock_threshold' => 'integer',
        ];
    }
}
