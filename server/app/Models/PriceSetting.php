<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The money values admins set (A-15, A-16, A-17, A-59), all in whole pesewas
 * (GHS 1 = 100 pesewas) so sums never pick up float rounding errors. There is one row; read
 * it with current(). Auditable, so the audit log holds the full history of every change.
 *
 * @property int $id
 * @property int|null $retail_price_pesewas
 * @property int|null $sale_commission_pesewas
 * @property int|null $second_pair_commission_pesewas
 * @property int|null $unit_cost_pesewas
 * @property Carbon|null $updated_at
 */
class PriceSetting extends Model
{
    use Auditable;

    /**
     * The id of the one settings row.
     */
    private const CURRENT_ID = 1;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'retail_price_pesewas',
        'sale_commission_pesewas',
        'second_pair_commission_pesewas',
        'unit_cost_pesewas',
    ];

    /**
     * The values in force now. Not saved yet (every value null) until an admin first sets them.
     */
    public static function current(): self
    {
        return self::firstOrNew(['id' => self::CURRENT_ID]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'retail_price_pesewas' => 'integer',
            'sale_commission_pesewas' => 'integer',
            'second_pair_commission_pesewas' => 'integer',
            'unit_cost_pesewas' => 'integer',
        ];
    }
}
