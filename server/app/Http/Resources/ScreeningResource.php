<?php

namespace App\Http\Resources;

use App\Models\Screening;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A stored screening and the server's outcome (S-69). Expects `symbols_count` loaded.
 *
 * @mixin Screening
 */
class ScreeningResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'idempotency_key' => $this->idempotency_key,
            'customer_id' => $this->customer_id,
            'protocol_version' => $this->protocol_version,
            'started_at' => $this->started_at,
            'ended_at' => $this->ended_at,
            /** Symbol records stored. */
            'symbol_count' => (int) $this->symbols_count,
            /**
             * S-105: the server's outcome, which replaces the phone's. `null` only for
             * screenings stored before server scoring existed.
             */
            'outcome' => $this->outcome,
            /** Why, e.g. `red_flag` or `fit_confirmed`. */
            'outcome_reason' => $this->outcome_reason,
            /**
             * S-89: the lens power the server's fit check confirmed, for a BUY; `null`
             * otherwise. A sale records it as the recommended power.
             */
            'fit_power' => $this->fit_power,
            /** When the server stored it. */
            'created_at' => $this->created_at,
        ];
    }
}
