<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query of GET /api/admin/demand-activities (A-37). Every filter is optional.
 */
class ListDemandActivitiesRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Held on or after this day, `YYYY-MM-DD`. */
            'from' => ['sometimes', 'date_format:Y-m-d'],
            /** Held on or before this day, `YYYY-MM-DD`. */
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
            /** Only activities in this region. */
            'region_id' => ['sometimes', 'integer', Rule::exists('regions', 'id')],
        ];
    }
}
