<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Rules\LensPower;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body of POST /api/admin/allocations (A-19, A-61). Who may call it is decided by the route
 * group (role:admin).
 */
class StoreAllocationRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** An active distributor's id. */
            'distributor_id' => [
                'required', 'uuid',
                Rule::exists('profiles', 'id')
                    ->where('role', ProfileRole::Distributor->value)
                    ->where('status', ProfileStatus::Active->value),
            ],
            /** One line per lens power; each power at most once. */
            'lines' => ['required', 'array', 'min:1'],
            /** Dioptres, e.g. `2.25`: inside the protocol's power range, on its step (A-78). */
            'lines.*.lens_power' => ['required', 'numeric', 'distinct', new LensPower],
            /** Pairs to send; at most what is free in the store. */
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            /** A-61: the day the distributor must have paid for this stock, `YYYY-MM-DD`; today or later. */
            'repayment_due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            /** Optional, e.g. which request this answers. */
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['distributor_id.exists' => 'Choose an active distributor.'];
    }
}
