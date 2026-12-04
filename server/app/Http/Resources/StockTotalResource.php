<?php

namespace App\Http\Resources;

use App\Stock\PowerTotal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A-23: the pairs of one lens power in the store, with distributors, and in all.
 *
 * @mixin PowerTotal
 */
class StockTotalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** Dioptres, e.g. `2.25`. */
            'lens_power' => (float) $this->lensPower,
            /** Pairs in Eyecon's store. */
            'store' => $this->store,
            /** Pairs held by all distributors together. */
            'distributors' => $this->distributors,
            /** `store` + `distributors`. */
            'total' => $this->total(),
            /** A-24: the alert level for distributors; `null` when none is set. */
            'low_stock_threshold' => $this->lowStockThreshold,
        ];
    }
}
