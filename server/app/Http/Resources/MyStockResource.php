<?php

namespace App\Http\Resources;

use App\Models\DistributorStock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * D-22, D-25: the pairs of one lens power the signed-in distributor holds, with the low-stock
 * warning. Expects `low_stock_threshold` selected from store_stock (App\Stock\StockLevels).
 * The first two fields match DistributorStockResource; it is not extended because Swagger
 * (Scramble) would then document the parent's fields only.
 *
 * @mixin DistributorStock
 */
class MyStockResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $threshold = $this->getAttribute('low_stock_threshold');

        return [
            /** Dioptres, e.g. `2.25`. */
            'lens_power' => (float) $this->lens_power,
            /** Pairs held. */
            'quantity' => $this->quantity,
            /** A-24: the level Eyecon set for this power; `null` when there is none. */
            'low_stock_threshold' => $threshold === null ? null : (int) $threshold,
            /** D-25: fewer pairs than the threshold, the same rule as the admin alert (A-25). */
            'low_stock' => $threshold !== null && $this->quantity < (int) $threshold,
        ];
    }
}
