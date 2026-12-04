<?php

namespace App\Http\Resources;

use App\Models\Referral;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A referral as the distributor assigned to follow it up sees it (D-34, D-35): only what they
 * need, so no other distributor's details and no customer phone. Expects `customer` and
 * `screening` loaded.
 *
 * @mixin Referral
 */
class AssignedReferralResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** `open` until it is closed as `completed`, `declined` or `unreachable`. */
            'status' => $this->status,
            /** A-45: whole days since it was raised, up to when it was closed. */
            'days_open' => $this->daysOpen(),
            /** Who to follow up. `name` is `null` once their personal data is deleted (#29). */
            'customer' => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ],
            /** Why the server referred them, e.g. `red_flag`. Never a diagnosis (S-75). */
            'reason' => $this->screening->outcome_reason,
            'assigned_at' => $this->assigned_at,
            'closed_at' => $this->closed_at,
            'close_note' => $this->close_note,
            /** When it was raised. */
            'created_at' => $this->created_at,
        ];
    }
}
