<?php

namespace App\Http\Resources;

use App\Models\StockRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * D-24: a distributor's request for more pairs of one lens power.
 *
 * @mixin StockRequest
 */
class StockRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** Who asked. */
            'distributor' => [
                'id' => $this->distributor->id,
                'full_name' => $this->distributor->full_name,
            ],
            /** Dioptres, e.g. `2.25`. */
            'lens_power' => (float) $this->lens_power,
            /** Pairs asked for. */
            'quantity' => $this->quantity,
            'note' => $this->note,
            'created_at' => $this->created_at,
        ];
    }
}
