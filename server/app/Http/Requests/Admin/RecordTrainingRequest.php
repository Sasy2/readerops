<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of PUT /api/admin/distributors/{distributor}/training (A-03). Who may call it is
 * decided by the route group (role:admin).
 */
class RecordTrainingRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** The day they were trained, `YYYY-MM-DD`; not in the future. */
            'trained_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }
}
