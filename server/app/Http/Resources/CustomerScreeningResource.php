<?php

namespace App\Http\Resources;

use App\Models\Screening;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * D-07: one screening in a customer's history, with the outcome the server decided (S-69).
 * Never a diagnosis (S-75), and not the symbols shown.
 *
 * @mixin Screening
 */
class CustomerScreeningResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'started_at' => $this->started_at,
            /** The server's outcome; `null` only for a screening stored before server scoring. */
            'outcome' => $this->outcome,
            /** Dioptres the customer chose, e.g. `2.0`; null when none was chosen. */
            'chosen_power' => $this->chosen_power === null ? null : (float) $this->chosen_power,
            /** D-40: false when another distributor served this returning customer. */
            'served_by_me' => $this->distributor_id === $request->user()->id,
        ];
    }
}
