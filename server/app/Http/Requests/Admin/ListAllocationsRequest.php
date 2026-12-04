<?php

namespace App\Http\Requests\Admin;

use App\Enums\AllocationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query of GET /api/admin/allocations. Who may call it is decided by the route group
 * (role:admin).
 */
class ListAllocationsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Only this distributor's allocations. */
            'distributor_id' => ['sometimes', 'uuid'],
            /** Only `pending` or only `confirmed` allocations. */
            'status' => ['sometimes', Rule::enum(AllocationStatus::class)],
        ];
    }
}
