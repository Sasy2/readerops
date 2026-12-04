<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filters for GET /api/admin/audit-logs (A-55). Who may call it is decided by the route
 * group (role:admin).
 */
class ListAuditLogsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** Only changes made by this user (their Supabase user id). */
            'user_id' => ['sometimes', 'uuid'],
            /** Only this kind of change. */
            'action' => ['sometimes', 'string', 'in:created,updated,deleted'],
            /** Only changes on or after this day, e.g. `2026-12-01`. */
            'from' => ['sometimes', 'date_format:Y-m-d'],
            /** Only changes on or before this day, inclusive. */
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
