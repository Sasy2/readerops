<?php

namespace App\Http\Requests\Admin;

use App\Rules\LensPower;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/admin/stock/receipts (A-18): one delivery, one line per lens power. Who
 * may call it is decided by the route group (role:admin).
 */
class ReceiveStockRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** The lens powers in the delivery; each power at most once. */
            'items' => ['required', 'array', 'min:1'],
            /** Dioptres, e.g. `2.25`: inside the protocol's power range, on its step (A-78). */
            'items.*.lens_power' => ['required', 'numeric', 'distinct', new LensPower],
            /** Pairs received. The upper bound catches a typed extra zero, not a real limit. */
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            /** Optional, e.g. the supplier's delivery reference. */
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
