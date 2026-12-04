<?php

namespace App\Models;

use App\Enums\AllocationStatus;
use App\Models\Concerns\Auditable;
use Database\Factories\AllocationFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Stock an admin sends to a distributor (A-19), pending until they confirm it (A-20), with
 * the day it must be paid for (A-61). Create one with App\Stock\StockAllocator.
 *
 * @property int $id
 * @property string $distributor_id
 * @property AllocationStatus $status
 * @property Carbon $repayment_due_on
 * @property string|null $note
 * @property string|null $created_by
 * @property Carbon|null $confirmed_at
 * @property Carbon $created_at
 * @property-read Profile $distributor
 * @property-read Collection<int, AllocationLine> $lines
 */
class Allocation extends Model
{
    use Auditable;

    /** @use HasFactory<AllocationFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['distributor_id', 'repayment_due_on', 'note', 'created_by'];

    /**
     * Unset status means pending, matching the column default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => AllocationStatus::Pending->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AllocationStatus::class,
            'repayment_due_on' => 'date',
            'confirmed_at' => 'datetime',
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
     * @return HasMany<AllocationLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(AllocationLine::class)->orderBy('lens_power');
    }

    /**
     * A-41: the distributor confirmed a different number of pairs than were sent, on any line.
     * Always false while pending. Expects `lines` loaded.
     */
    public function hasMismatch(): bool
    {
        return $this->status === AllocationStatus::Confirmed
            && $this->lines->contains(fn (AllocationLine $line): bool => $line->received_quantity !== $line->quantity);
    }
}
