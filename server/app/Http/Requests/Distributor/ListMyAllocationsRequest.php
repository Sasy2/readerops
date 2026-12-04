<?php

namespace App\Http\Requests\Distributor;

use App\Enums\AllocationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query of GET /api/distributor/allocations. Who may call it is decided by the route group
 * (role:distributor); the list is always the signed-in distributor's own.
 */
class ListMyAllocationsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Only `pending` (still to confirm) or only `confirmed` allocations. */
            'status' => ['sometimes', Rule::enum(AllocationStatus::class)],
        ];
    }
}
