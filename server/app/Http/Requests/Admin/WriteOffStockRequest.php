<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProfileRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body of POST /api/admin/stock/write-offs (A-27). Who may call it is decided by the route
 * group (role:admin).
 */
class WriteOffStockRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Whose stock is written off; leave out or `null` for Eyecon's store. */
            'distributor_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('profiles', 'id')->where('role', ProfileRole::Distributor->value)],
            /** One line per lens power; each power at most once. */
            'items' => ['required', 'array', 'min:1'],
            // Not LensPower: pairs held from before a protocol change must still be removable.
            /** Dioptres, e.g. `2.25`: a power that is held. */
            'items.*.lens_power' => ['required', 'numeric', 'distinct'],
            /** Pairs written off; at most what is held. */
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            /** A-27: required, e.g. "Broken in transport". Kept on every movement. */
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'distributor_id.exists' => 'Choose a distributor, or leave it empty for the store.',
            'reason.required' => 'Say why this stock is written off.',
        ];
    }
}
