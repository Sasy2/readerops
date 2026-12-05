<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A pair of readers sold against a same-day BUY screening (D-26 to D-30, S-89, S-90). Only
 * App\Sales\SaleRecorder writes one, after the server has checked the screening and taken
 * the pair from the distributor's stock.
 *
 * @property string $id
 * @property string $idempotency_key
 * @property string $screening_id
 * @property int $customer_id
 * @property string $distributor_id
 * @property string $recommended_power the power the server's fit check confirmed
 * @property string $sold_power the power that left the distributor's stock
 * @property PaymentMethod $payment_method
 * @property Carbon $sold_at
 * @property int $stock_movement_id
 * @property bool $second_pair the customer had already bought a pair (D-29)
 * @property Carbon|null $second_pair_offer_sent_at when the C-06 offer was claimed for sending
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'idempotency_key', 'screening_id', 'customer_id', 'distributor_id', 'recommended_power',
        'sold_power', 'payment_method', 'sold_at', 'stock_movement_id', 'second_pair',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recommended_power' => 'decimal:2',
            'sold_power' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'sold_at' => 'datetime',
            'second_pair' => 'boolean',
            'second_pair_offer_sent_at' => 'datetime',
        ];
    }

    /**
     * The distributor who made the sale.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'distributor_id');
    }

    /**
     * @return BelongsTo<Screening, $this>
     */
    public function screening(): BelongsTo
    {
        return $this->belongsTo(Screening::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<StockMovement, $this>
     */
    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class);
    }

    /**
     * X-05: what the distributor earns for this sale.
     *
     * @return HasOne<CommissionLine, $this>
     */
    public function commissionLine(): HasOne
    {
        return $this->hasOne(CommissionLine::class);
    }
}
