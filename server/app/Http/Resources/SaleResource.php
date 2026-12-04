<?php

namespace App\Http\Resources;

use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A sale as its distributor sees it (D-26 to D-30, S-89).
 *
 * @mixin Sale
 */
class SaleResource extends JsonResource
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
            /** S-89: the power the server's fit check confirmed. */
            'recommended_power' => $this->recommended_power,
            /** S-89: the power that left your stock. */
            'sold_power' => $this->sold_power,
            'payment_method' => $this->payment_method,
            /** D-29: the customer had already bought a pair. Set by the server. */
            'second_pair' => $this->second_pair,
            /**
             * X-05, A-49: what you earn for this sale, at the rate in force when it was accepted.
             * `pending` until a person has reviewed a quality flag on it; `verified` otherwise.
             */
            'commission' => $this->commissionLine === null ? null : [
                'amount_pesewas' => $this->commissionLine->amount_pesewas,
                'status' => $this->commissionLine->status,
            ],
            /** When the phone recorded the sale. */
            'sold_at' => $this->sold_at,
            /** When the server stored it. */
            'created_at' => $this->created_at,
        ];
    }
}
