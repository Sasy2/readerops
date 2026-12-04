<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/admin/regions (A-01). Who may call it is decided by the route group
 * (role:admin).
 */
class StoreRegionRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** Shown to admins when assigning distributors; unique. */
            'name' => ['required', 'string', 'max:120', 'unique:regions,name'],
            /** Optional notes, e.g. which districts the region covers. */
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
