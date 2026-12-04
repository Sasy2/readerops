<?php

namespace App\Http\Resources;

use App\Credit\UnpaidCharge;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * D-42: one allocation's charge that the distributor has not fully paid yet.
 *
 * @mixin UnpaidCharge
 */
class UnpaidChargeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** The confirmed allocation this charge is for. */
            'allocation_id' => $this->charge->allocation_id,
            /** Pairs charged. */
            'quantity' => $this->charge->quantity,
            /** What the allocation cost when it was charged, in whole pesewas. */
            'amount_pesewas' => $this->charge->amount_pesewas,
            /** What is still owed on it, in whole pesewas. */
            'remaining_pesewas' => $this->remainingPesewas,
            /** The day it must be paid (A-61). */
            'due_on' => $this->charge->due_on->toDateString(),
            /** True once the due day has passed (A-65). */
            'overdue' => $this->overdue,
        ];
    }
}
