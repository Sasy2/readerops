<?php

namespace App\Http\Requests\Admin;

use App\Rules\LensPower;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of PUT /api/admin/stock/thresholds (A-24). Who may call it is decided by the route
 * group (role:admin).
 */
class SetLowStockThresholdRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Dioptres, e.g. `2.25`: inside the protocol's power range, on its step (A-78). */
            'lens_power' => ['required', 'numeric', new LensPower],
            /** A distributor holding fewer pairs than this is low. `null` turns the alert off. */
            'low_stock_threshold' => ['present', 'nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
