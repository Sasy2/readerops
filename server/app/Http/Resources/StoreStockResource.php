<?php

namespace App\Http\Resources;

use App\Models\StoreStock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One lens power in Eyecon's store, with its low-stock threshold.
 *
 * @mixin StoreStock
 */
class StoreStockResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** Dioptres, e.g. `2.25`. */
            'lens_power' => (float) $this->lens_power,
            /** Pairs in Eyecon's store. */
            'quantity' => $this->quantity,
            /** A-24: a distributor holding fewer pairs is low; `null` when no alert is set. */
            'low_stock_threshold' => $this->low_stock_threshold,
        ];
    }
}
