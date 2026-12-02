<?php

namespace App\Http\Resources;

use App\Enums\ProfileRole;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in user, as the client needs it to choose what to show (X-02).
 *
 * @mixin Profile
 */
class MeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** The Supabase user id. */
            'id' => $this->id,
            'full_name' => $this->full_name,
            'role' => $this->role,
            'status' => $this->status,
            // Only for distributors. TODO(#20): fill from the distributor's assigned region and
            // community once regions exist (#19); until then they are always null.
            $this->mergeWhen($this->role === ProfileRole::Distributor, [
                /** The distributor's region; null until regions exist. */
                'region' => null,
                /** The distributor's community; null until regions exist. */
                'community' => null,
            ]),
        ];
    }
}
