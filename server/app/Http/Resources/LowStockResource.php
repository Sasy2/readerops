<?php

namespace App\Http\Resources;

use App\Models\DistributorStock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A-25: a distributor holding fewer pairs of a lens power than its threshold.
 *
 * @mixin DistributorStock
 */
class LowStockResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'distributor' => [
                'id' => $this->distributor->id,
                'full_name' => $this->distributor->full_name,
            ],
            /** Dioptres, e.g. `2.25`. */
            'lens_power' => (float) $this->lens_power,
            /** Pairs the distributor holds now. */
            'quantity' => $this->quantity,
            /** A-24: the level they are below. */
            'low_stock_threshold' => (int) $this->getAttribute('low_stock_threshold'),
        ];
    }
}
