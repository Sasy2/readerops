<?php

namespace App\Http\Resources;

use App\Models\CreditEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One change to what a distributor owes (A-67).
 *
 * @mixin CreditEntry
 */
class CreditEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** `charge`, `repayment` or `return_credit`. */
            'type' => $this->type,
            /** Whole pesewas: positive adds to the balance, negative lowers it. */
            'amount_pesewas' => $this->amount_pesewas,
            /** Charges and returns: pairs. */
            'quantity' => $this->quantity,
            /** Charges and returns: the unit cost they were valued at, in pesewas. */
            'unit_cost_pesewas' => $this->unit_cost_pesewas,
            /** Charges: the confirmed allocation. */
            'allocation_id' => $this->allocation_id,
            /** Charges: the day it must be paid (A-61). */
            'due_on' => $this->due_on?->toDateString(),
            /** Repayments: the day the cash was handed over (A-62). */
            'paid_on' => $this->paid_on?->toDateString(),
            /** The admin who received the repayment (A-63) or recorded the return; null for the system. */
            'recorded_by' => $this->recorded_by,
            'note' => $this->note,
            'created_at' => $this->created_at,
        ];
    }
}
