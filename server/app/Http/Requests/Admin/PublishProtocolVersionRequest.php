<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/admin/protocol-versions/{id}/publish (A-68). Who may call it is decided
 * by the route group (role:admin).
 */
class PublishProtocolVersionRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** A-68: who reviewed this version, e.g. the vision science advisor. */
            'reviewer_name' => ['required', 'string', 'max:120'],
            /** A-68: the day they reviewed it, e.g. `2026-12-03`. Not in the future. */
            'reviewed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }
}
