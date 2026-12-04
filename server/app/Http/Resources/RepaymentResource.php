<?php

namespace App\Http\Resources;

use App\Models\CreditEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * D-43: cash a distributor paid, as the distributor sees it. Leaves out the admin who
 * received it and the admin's note: those are internal records (A-63).
 *
 * @mixin CreditEntry
 */
class RepaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** The cash paid, in whole pesewas (positive). */
            'amount_pesewas' => (int) -$this->amount_pesewas,
            /** The day the cash was handed over (A-62). */
            'paid_on' => $this->paid_on?->toDateString(),
            'created_at' => $this->created_at,
        ];
    }
}
