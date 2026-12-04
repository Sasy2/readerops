<?php

namespace App\Http\Resources;

use App\Models\Referral;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A referral to follow up (A-45 to A-47). Expects `customer`, `screening.distributor` and
 * `assignee` loaded.
 *
 * @mixin Referral
 */
class ReferralResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** `open` until an admin closes it as `completed`, `declined` or `unreachable`. */
            'status' => $this->status,
            /** A-45: whole days since it was raised, up to when it was closed. */
            'days_open' => (int) $this->created_at->diffInDays($this->closed_at ?? now()),
            /** Who to contact. Name and phone are `null` once their personal data is deleted (#29). */
            'customer' => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                /** `+233XXXXXXXXX`. */
                'phone' => $this->customer->phone,
            ],
            /** Why the server referred them, e.g. `red_flag`. */
            'reason' => $this->screening->outcome_reason,
            'screening_id' => $this->screening_id,
            /** The distributor who screened them. */
            'screened_by' => [
                'id' => $this->screening->distributor->id,
                'full_name' => $this->screening->distributor->full_name,
            ],
            /** A-46: the distributor following it up; `null` until assigned. */
            'assignee' => $this->assignee === null ? null : [
                'id' => $this->assignee->id,
                'full_name' => $this->assignee->full_name,
            ],
            'assigned_at' => $this->assigned_at,
            'closed_at' => $this->closed_at,
            'close_note' => $this->close_note,
            /** When it was raised. */
            'created_at' => $this->created_at,
        ];
    }
}
