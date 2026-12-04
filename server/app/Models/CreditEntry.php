<?php

namespace App\Models;

use App\Enums\CreditEntryType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One change to what a distributor owes (A-60 to A-67). Append-only: a mistake is corrected
 * with a new entry, never by editing one, so the credit history stays complete (A-67). Write
 * entries only through App\Credit\CreditLedger.
 *
 * @property int $id
 * @property string $distributor_id
 * @property CreditEntryType $type
 * @property int $amount_pesewas positive adds to the balance, negative lowers it
 * @property int|null $quantity
 * @property int|null $unit_cost_pesewas
 * @property int|null $allocation_id
 * @property Carbon|null $due_on
 * @property Carbon|null $paid_on
 * @property string|null $recorded_by
 * @property string|null $note
 * @property Carbon $created_at
 */
class CreditEntry extends Model
{
    use Auditable;

    const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'distributor_id', 'type', 'amount_pesewas', 'quantity', 'unit_cost_pesewas',
        'allocation_id', 'due_on', 'paid_on', 'recorded_by', 'note',
    ];

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('Credit entries are append-only (A-67).');
        static::updating($refuse);
        static::deleting($refuse);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CreditEntryType::class,
            'amount_pesewas' => 'integer',
            'quantity' => 'integer',
            'unit_cost_pesewas' => 'integer',
            'due_on' => 'date',
            'paid_on' => 'date',
        ];
    }
}
