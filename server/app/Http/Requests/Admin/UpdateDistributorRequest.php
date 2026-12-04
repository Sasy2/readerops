<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of PATCH /api/admin/distributors/{distributor} (A-01): move a distributor to another
 * region or community. Only the fields sent are changed. Who may call it is decided by the
 * route group (role:admin).
 */
class UpdateDistributorRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'region_id' => ['sometimes', 'required', 'integer', 'exists:regions,id'],
            'community' => ['sometimes', 'required', 'string', 'max:120'],
        ];
    }
}
