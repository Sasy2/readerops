<?php

namespace App\Models;

use App\Enums\ReferralStatus;
use App\Models\Concerns\Auditable;
use Database\Factories\ReferralFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * A customer sent for a full eye check after a REFER screening (S-26), followed up by a
 * distributor until an admin or the assigned distributor closes it (A-45 to A-47, D-34, D-35).
 * Raised by the scorer (#34).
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
 * @property Carbon|null $reminder_sent_at when the C-05 reminder was claimed for sending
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
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === ReferralStatus::Open;
    }

    /**
     * A-45: whole days since it was raised, up to when it was closed.
     */
    public function daysOpen(): int
    {
        return (int) $this->created_at->diffInDays($this->closed_at ?? now());
    }

    /**
     * Runs the change on this referral re-read under a lock, so two people acting at once
     * get one 409, not a closed referral reassigned or closed twice. A closed referral is
     * final for admins and distributors alike.
     *
     * @param  callable(Referral): void  $change  receives the locked, still-open referral
     * @return Referral the referral after the change
     *
     * @throws ConflictHttpException 409: the referral is already closed
     */
    public function changeWhileOpen(callable $change): Referral
    {
        return DB::transaction(function () use ($change): Referral {
            $locked = self::lockForUpdate()->findOrFail($this->id);
            if (! $locked->isOpen()) {
                throw new ConflictHttpException('This referral is already closed.');
            }
            $change($locked);

            return $locked;
        });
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
     * A-47, D-35: record how the follow-up ended. Call it through changeWhileOpen().
     *
     * @param  string|null  $closedBy  the Supabase user id of the admin, or of the assigned distributor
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
