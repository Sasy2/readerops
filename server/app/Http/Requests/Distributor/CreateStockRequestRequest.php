<?php

namespace App\Http\Requests\Distributor;

use App\Rules\LensPower;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/distributor/stock-requests (D-24). Who may call it is decided by the
 * route group (role:distributor); the request is always made for the signed-in distributor.
 */
class CreateStockRequestRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Dioptres, e.g. `2.25`: inside the protocol's power range, on its step (A-78). */
            'lens_power' => ['required', 'numeric', new LensPower],
            /** Pairs wanted. The upper bound catches a typed extra zero, not a real limit. */
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            /** Optional, e.g. why more is needed. */
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
