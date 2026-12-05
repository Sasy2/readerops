<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\CommissionStatementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A-48, D-33: what a distributor earned in one month, from verified commission lines only.
 * Only App\Commission\StatementGenerator creates one. A money record: audited (X-07), never
 * deleted, and its totals never change (the database refuses both). Owned by the distributor
 * (App\Policies\CommissionStatementPolicy).
 *
 * @property int $id
 * @property string $distributor_id
 * @property string $month `YYYY-MM`
 * @property int $line_count
 * @property int $total_pesewas
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Profile $distributor
 */
class CommissionStatement extends Model
{
    use Auditable;

    /** @use HasFactory<CommissionStatementFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['distributor_id', 'month', 'line_count', 'total_pesewas'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'line_count' => 'integer',
            'total_pesewas' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'distributor_id');
    }

    /**
     * The commission lines this statement adds up.
     *
     * @return HasMany<CommissionLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(CommissionLine::class, 'statement_id');
    }
}
