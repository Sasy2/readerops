<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of PUT /api/admin/price-settings. Who may call it is decided by the route group
 * (role:admin). Every amount is whole pesewas (GHS 1 = 100 pesewas), so the API never parses
 * a decimal: the client converts cedis to pesewas.
 */
class UpdatePriceSettingsRequest extends FormRequest
{
    /**
     * Largest amount the integer columns hold (Postgres `integer`).
     */
    private const MAX_PESEWAS = 2147483647;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $amount = ['required', 'integer', 'min:0', 'max:'.self::MAX_PESEWAS];

        return [
            /** A-15: what a customer pays for one pair, in pesewas, e.g. `5000` for GHS 50.00. */
            'retail_price_pesewas' => $amount,
            /** A-16: commission a distributor earns per verified sale, in pesewas. */
            'sale_commission_pesewas' => $amount,
            /** A-17: commission for a customer's second pair, in pesewas. */
            'second_pair_commission_pesewas' => $amount,
            /** A-59: what a distributor owes per pair of stock they receive, in pesewas. */
            'unit_cost_pesewas' => $amount,
        ];
    }
}
