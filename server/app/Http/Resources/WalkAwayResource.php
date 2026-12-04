<?php

namespace App\Http\Resources;

use App\Models\WalkAway;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A walk-away as its distributor sees it (D-31, S-88).
 *
 * @mixin WalkAway
 */
class WalkAwayResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'idempotency_key' => $this->idempotency_key,
            'screening_id' => $this->screening_id,
            'customer_id' => $this->customer_id,
            /** The power the customer needed, which was out of stock. */
            'lens_power' => $this->lens_power,
            /** When the phone recorded it. */
            'recorded_at' => $this->recorded_at,
            /** When the server stored it. */
            'created_at' => $this->created_at,
        ];
    }
}
