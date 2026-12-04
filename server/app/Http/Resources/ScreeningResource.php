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
             * S-105: the server's outcome, which replaces the phone's. `null` while the
             * screening is not scored yet: keep showing "pending check" (S-73).
             */
            'outcome' => $this->outcome,
            /** Why, e.g. `red_flag`; `null` while not scored. */
            'outcome_reason' => $this->outcome_reason,
            /** When the server stored it. */
            'created_at' => $this->created_at,
        ];
    }
}
