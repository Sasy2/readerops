<?php

namespace App\Models;

use App\Enums\CommissionKind;
use App\Enums\CommissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What a distributor earns for one sale the server accepted (X-05, A-49). Only
 * App\Sales\SaleRecorder creates one, with the sale.
 *
 * @property int $id
 * @property string $sale_id
 * @property string $distributor_id
 * @property CommissionKind $kind
 * @property int $amount_pesewas the rate in force when the sale was accepted
 * @property CommissionStatus $status
 * @property Carbon|null $verified_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class CommissionLine extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['sale_id', 'distributor_id', 'kind', 'amount_pesewas', 'status', 'verified_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CommissionKind::class,
            'amount_pesewas' => 'integer',
            'status' => CommissionStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
