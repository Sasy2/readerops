<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body of POST /api/admin/demand-activities (A-37).
 */
class StoreDemandActivityRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** The day it happened, `YYYY-MM-DD`, not in the future. */
            'held_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            /** The programme region it was in, if any. */
            'region_id' => ['sometimes', 'nullable', 'integer', Rule::exists('regions', 'id')],
            /** Where, as people name it, e.g. `Makola market`. */
            'area' => ['required', 'string', 'max:120'],
            /** Roughly how many people it reached. */
            'people_reached' => ['required', 'integer', 'min:0', 'max:1000000'],
            /** What was done, e.g. `Talk after Sunday service`. */
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
