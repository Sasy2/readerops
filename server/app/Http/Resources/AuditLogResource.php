<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One audit log entry as an admin sees it.
 *
 * @mixin AuditLog
 */
class AuditLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** Who made the change; `null` when the system did. */
            'user_id' => $this->user_id,
            /** `created`, `updated` or `deleted`. */
            'action' => $this->action,
            /** The table that changed, e.g. `profiles`. */
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            /** The changed fields before the change; `null` for `created`. */
            'old_values' => $this->old_values,
            /** The changed fields after the change; `null` for `deleted`. */
            'new_values' => $this->new_values,
            'created_at' => $this->created_at,
        ];
    }
}
