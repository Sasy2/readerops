<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/admin/demand-activities. Who may call it is decided by the route group (role:admin).
 */
class StoreDemandActivityRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** The day the activity took place (`YYYY-MM-DD`), today or earlier. */
            'activity_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            /** Where it took place, e.g. a market or community name. */
            'area' => ['required', 'string', 'max:120'],
            /** Estimated number of people reached. */
            'people_reached' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
