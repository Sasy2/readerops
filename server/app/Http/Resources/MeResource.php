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
            // Only for distributors.
            $this->mergeWhen($this->role === ProfileRole::Distributor, fn (): array => [
                /** The distributor's region; null until an admin assigns one. */
                'region' => $this->distributor?->region?->name,
                /** The distributor's community; null until an admin sets it. */
                'community' => $this->distributor?->community,
                /**
                 * A-04: false until an admin records their training; the app shows no screening
                 * until it is true.
                 */
                'can_screen' => $this->distributor?->canScreen() ?? false,
            ]),
        ];
    }
}
