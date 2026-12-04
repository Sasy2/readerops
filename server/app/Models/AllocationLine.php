<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The pairs of one lens power in an allocation (A-19).
 *
 * @property int $id
 * @property int $allocation_id
 * @property string $lens_power dioptres, two decimals, e.g. "2.25"
 * @property int $quantity pairs sent
 * @property int|null $received_quantity pairs the distributor confirmed (D-23); null while pending
 */
class AllocationLine extends Model
{
    use Auditable;

    /**
     * @var list<string>
     */
    protected $fillable = ['allocation_id', 'lens_power', 'quantity'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lens_power' => 'decimal:2',
            'quantity' => 'integer',
            'received_quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Allocation, $this>
     */
    public function allocation(): BelongsTo
    {
        return $this->belongsTo(Allocation::class);
    }
}
