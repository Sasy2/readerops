<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * X-07: writes an audit_logs row for every create, update and delete of the model, with the
 * signed-in user (null for the system). Hidden attributes and timestamps are left out, so
 * nothing the API never shows is copied into the log. See CONTRIBUTING.md > The audit log.
 *
 * Bulk queries (`Model::where(...)->update(...)`) fire no model events and are not logged.
 *
 * @mixin Model
 */
trait Auditable
{
    /**
     * Laravel calls this when the model boots, because the method is named boot<TraitName>.
     */
    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => $model->writeAuditLog('created', null, $model->getAttributes()));

        static::updated(function (Model $model): void {
            $changes = $model->getChanges();
            $model->writeAuditLog('updated', array_intersect_key($model->getRawOriginal(), $changes), $changes);
        });

        static::deleted(fn (Model $model) => $model->writeAuditLog('deleted', $model->getRawOriginal(), null));
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    protected function writeAuditLog(string $action, ?array $oldValues, ?array $newValues): void
    {
        $oldValues = $this->auditableValues($oldValues);
        $newValues = $this->auditableValues($newValues);

        // An update that only touched timestamps or hidden fields changed nothing worth logging.
        if ($oldValues === [] && $newValues === []) {
            return;
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => $this->getTable(),
            'entity_id' => (string) $this->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    private function auditableValues(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $excluded = [...$this->getHidden(), $this->getCreatedAtColumn(), $this->getUpdatedAtColumn()];

        return array_diff_key($values, array_flip(array_filter($excluded)));
    }
}
