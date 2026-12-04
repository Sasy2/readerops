<?php

namespace App\Http\Requests\Admin;

use App\Models\Region;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body of PATCH /api/admin/regions/{region} (A-01). Only the fields sent are changed. Who may
 * call it is decided by the route group (role:admin).
 */
class UpdateRegionRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Region $region */
        $region = $this->route('region');

        return [
            /** New name; unique, but the region may keep its own name. */
            'name' => ['sometimes', 'required', 'string', 'max:120', Rule::unique('regions', 'name')->ignore($region)],
            /** New notes; `null` clears them. */
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
