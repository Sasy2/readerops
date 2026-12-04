<?php

namespace App\Http\Resources;

use App\Models\DistributorStock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A-22: the pairs of one lens power a distributor holds now.
 *
 * @mixin DistributorStock
 */
class DistributorStockResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** Dioptres, e.g. `2.25`. */
            'lens_power' => (float) $this->lens_power,
            /** Pairs held. */
            'quantity' => $this->quantity,
        ];
    }
}
