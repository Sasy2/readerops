<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProfileRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body of POST /api/admin/stock/returns (A-26). Who may call it is decided by the route group
 * (role:admin).
 */
class ReturnStockRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** The distributor bringing stock back; a deactivated one too, which is the usual case. */
            'distributor_id' => ['required', 'uuid', Rule::exists('profiles', 'id')->where('role', ProfileRole::Distributor->value)],
            /** One line per lens power; each power at most once. */
            'items' => ['required', 'array', 'min:1'],
            // Not LensPower: pairs held from before a protocol change must still be returnable.
            // A power the distributor doesn't hold is refused by StockLedger.
            /** Dioptres, e.g. `2.25`: a power the distributor holds. */
            'items.*.lens_power' => ['required', 'numeric', 'distinct'],
            /** Pairs returned; at most what the distributor holds. */
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            /** Optional, e.g. why they were returned. */
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['distributor_id.exists' => 'Choose a distributor.'];
    }
}
