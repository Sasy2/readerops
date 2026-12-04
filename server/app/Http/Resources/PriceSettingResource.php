<?php

namespace App\Http\Resources;

use App\Models\PriceSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The current prices, commission and unit cost, in whole pesewas (GHS 1 = 100 pesewas).
 *
 * @mixin PriceSetting
 */
class PriceSettingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** A-15: price of one pair to the customer; `null` until an admin sets it. */
            'retail_price_pesewas' => $this->retail_price_pesewas,
            /** A-16: commission per verified sale; `null` until set. */
            'sale_commission_pesewas' => $this->sale_commission_pesewas,
            /** A-17: commission for a second pair; `null` until set. */
            'second_pair_commission_pesewas' => $this->second_pair_commission_pesewas,
            /** A-59: amount a distributor owes per pair received; `null` until set. */
            'unit_cost_pesewas' => $this->unit_cost_pesewas,
            /** When an admin last changed a value; `null` if never set. */
            'updated_at' => $this->updated_at,
        ];
    }
}
