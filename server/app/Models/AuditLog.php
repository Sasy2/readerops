<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One create, update or delete of an Auditable model (X-07). Rows are only ever inserted:
 * the database rejects UPDATE and DELETE on audit_logs (A-56).
 *
 * @property int $id
 * @property string|null $user_id
 * @property string $action
 * @property string $entity_type
 * @property string $entity_id
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property Carbon $created_at
 */
class AuditLog extends Model
{
    // Rows never change, so there is no updated_at.
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'action', 'entity_type', 'entity_id', 'old_values', 'new_values'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    /**
     * A-55: narrow the log to the filters given; a missing filter is not applied.
     *
     * @param  Builder<AuditLog>  $query
     * @param  array{user_id?: string, action?: string, from?: string, to?: string}  $filters
     * @return Builder<AuditLog>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['user_id'] ?? null, fn (Builder $query, string $userId) => $query->where('user_id', $userId))
            ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->where('action', $action))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()));
    }
}
