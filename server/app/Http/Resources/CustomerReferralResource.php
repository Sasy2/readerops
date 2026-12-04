<?php

namespace App\Http\Resources;

use App\Models\Referral;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * D-07: one referral in a customer's history. Never a diagnosis (S-75): the status only.
 *
 * @mixin Referral
 */
class CustomerReferralResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** The screening that raised it. */
            'screening_id' => $this->screening_id,
            /** `open`, `completed`, `declined` or `unreachable` (A-47). */
            'status' => $this->status,
            /** When it was raised. */
            'created_at' => $this->created_at,
            'closed_at' => $this->closed_at,
        ];
    }
}
