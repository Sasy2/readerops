<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One change to a stock quantity: the ledger behind every balance. Written only by
 * App\Stock\StockLedger and never changed afterwards, so it is not Auditable itself: it already
 * is the record of who changed what.
 *
 * @property int $id
 * @property StockMovementType $type
 * @property string $lens_power dioptres, two decimals, e.g. "2.25"
 * @property int $quantity positive in, negative out
 * @property string|null $distributor_id null for Eyecon's store
 * @property string|null $user_id
 * @property string|null $note
 * @property Carbon $created_at
 */
class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use HasFactory;

    // Rows never change, so there is no updated_at.
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['type', 'lens_power', 'quantity', 'distributor_id', 'user_id', 'note'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'lens_power' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }
}
