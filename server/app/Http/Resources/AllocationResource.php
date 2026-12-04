<?php

namespace App\Http\Resources;

use App\Models\Allocation;
use App\Models\AllocationLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Stock sent to a distributor (A-19, A-20, A-61). Expects `distributor` and `lines` loaded.
 *
 * @mixin Allocation
 */
class AllocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** Who the stock is for. */
            'distributor' => [
                'id' => $this->distributor->id,
                'full_name' => $this->distributor->full_name,
            ],
            /** A-20: `pending` until the distributor confirms what arrived. */
            'status' => $this->status,
            /** One per lens power, lowest power first. */
            'lines' => $this->lines->map(fn (AllocationLine $line): array => [
                /** Dioptres, e.g. `2.25`. */
                'lens_power' => (float) $line->lens_power,
                /** Pairs sent. */
                'quantity' => $line->quantity,
                /** D-23: pairs the distributor confirmed; `null` while pending. */
                'received_quantity' => $line->received_quantity,
            ])->all(),
            /** Pairs across every line. */
            'total_quantity' => (int) $this->lines->sum('quantity'),
            /** A-61: the day it must be paid for. */
            'repayment_due_on' => $this->repayment_due_on->toDateString(),
            'note' => $this->note,
            /** The admin who allocated it (Supabase user id). */
            'created_by' => $this->created_by,
            /** A-41: confirmed with a different number of pairs than were sent, on any line. */
            'mismatch' => $this->hasMismatch(),
            'confirmed_at' => $this->confirmed_at,
            'created_at' => $this->created_at,
        ];
    }
}
