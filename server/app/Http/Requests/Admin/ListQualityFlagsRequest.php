<?php

namespace App\Http\Requests\Admin;

use App\Enums\QualityFlagType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query of GET /api/admin/quality-flags (A-44). Every filter is optional.
 */
class ListQualityFlagsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Only this distributor's flags. */
            'distributor_id' => ['sometimes', 'uuid'],
            /** Only flags of this type. */
            'type' => ['sometimes', 'string', Rule::enum(QualityFlagType::class)],
            /** Raised on or after this day, `YYYY-MM-DD`. */
            'from' => ['sometimes', 'date_format:Y-m-d'],
            /** Raised on or before this day, `YYYY-MM-DD`. */
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }
}
