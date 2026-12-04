<?php

namespace App\Http\Resources;

use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * A distributor as admins see them (A-01, A-02, A-07). Expects the profile loaded with
 * `distributor.region`, `distributor_stock_sum_quantity` and `stock_requests_max_created_at`
 * (DistributorController::forAdmins()).
 *
 * @mixin Profile
 */
class DistributorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $region = $this->distributor?->region;
        $lastActivity = $this->stock_requests_max_created_at;

        return [
            /** The Supabase user id. */
            'id' => $this->id,
            'full_name' => $this->full_name,
            /** `+233XXXXXXXXX`. */
            'phone' => $this->phone,
            /** Null only for distributors registered before regions existed. */
            'region' => $region === null ? null : ['id' => $region->id, 'name' => $region->name],
            'community' => $this->distributor?->community,
            /**
             * A-03: the day they were trained; null until an admin records it.
             *
             * @var string|null
             */
            'trained_on' => $this->distributor?->trained_on?->toDateString(),
            /** `deactivated` distributors cannot sign in (A-05). */
            'status' => $this->status,
            /** A-07: pairs held across every lens power. */
            'stock_held' => (int) $this->distributor_stock_sum_quantity,
            /**
             * A-07: when they last did something in the app; null if never.
             *
             * @var string|null
             */
            'last_activity_at' => $lastActivity === null ? null : Carbon::parse($lastActivity)->toIso8601ZuluString(),
            'created_at' => $this->created_at,
        ];
    }
}
