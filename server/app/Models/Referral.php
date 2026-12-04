<?php

namespace App\Models;

use App\Enums\ReferralStatus;
use App\Models\Concerns\Auditable;
use Database\Factories\ReferralFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A customer sent for a full eye check after a REFER screening (S-26), followed up by a
 * distributor until an admin closes it (A-45 to A-47). Raised by the scorer (#34).
 *
 * @property int $id
 * @property string $screening_id
 * @property int $customer_id
 * @property ReferralStatus $status
 * @property string|null $assigned_to
 * @property Carbon|null $assigned_at
 * @property string|null $assigned_by
 * @property Carbon|null $closed_at
 * @property string|null $closed_by
 * @property string|null $close_note
 * @property Carbon $created_at
 * @property-read Screening $screening
 * @property-read Customer $customer
 * @property-read Profile|null $assignee
 */
class Referral extends Model
{
    use Auditable;

    /** @use HasFactory<ReferralFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['screening_id', 'customer_id'];

    /**
     * Unset status means open, matching the column default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ReferralStatus::Open->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReferralStatus::class,
            'assigned_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === ReferralStatus::Open;
    }

    /**
     * A-46: hand the follow-up to a distributor. Assigning again replaces the last one.
     *
     * @param  string|null  $assignedBy  the admin's Supabase user id
     */
    public function assignTo(string $distributorId, ?string $assignedBy): void
    {
        $this->forceFill([
            'assigned_to' => $distributorId,
            'assigned_at' => now(),
            'assigned_by' => $assignedBy,
        ])->save();
    }

    /**
     * A-47: record how the follow-up ended.
     *
     * @param  string|null  $closedBy  the admin's Supabase user id
     */
    public function close(ReferralStatus $status, ?string $note, ?string $closedBy): void
    {
        $this->forceFill([
            'status' => $status,
            'close_note' => $note,
            'closed_at' => now(),
            'closed_by' => $closedBy,
        ])->save();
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
     * @return BelongsTo<Profile, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'assigned_to');
    }
}
