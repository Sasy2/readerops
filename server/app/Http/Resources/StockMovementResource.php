<?php

namespace App\Http\Resources;

use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One change to a stock quantity.
 *
 * @mixin StockMovement
 */
class StockMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** Why it changed, e.g. `received`. */
            'type' => $this->type,
            /** Dioptres, e.g. `2.25`. */
            'lens_power' => (float) $this->lens_power,
            /** Pairs: positive in, negative out. */
            'quantity' => $this->quantity,
            /** Whose stock changed; `null` for Eyecon's store. */
            'distributor_id' => $this->distributor_id,
            /** Who recorded it; `null` when the system did. */
            'user_id' => $this->user_id,
            'note' => $this->note,
            'created_at' => $this->created_at,
        ];
    }
}
