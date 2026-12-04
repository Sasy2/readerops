<?php

namespace App\Http\Requests\Distributor;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/distributor/allocations/{allocation}/confirm (D-23). Who may call it is
 * decided by the route group (role:distributor) and AllocationPolicy. Whether the lines match
 * the allocation is checked by App\Stock\AllocationConfirmer.
 */
class ConfirmAllocationRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** One entry for every lens power in the allocation. */
            'lines' => ['required', 'array', 'min:1'],
            /** Dioptres, e.g. `2.25`: a lens power of this allocation, each once. */
            'lines.*.lens_power' => ['required', 'numeric', 'distinct'],
            /** D-23: pairs that actually arrived, from 0 up to the pairs sent. */
            'lines.*.received_quantity' => ['required', 'integer', 'min:0'],
        ];
    }
}
