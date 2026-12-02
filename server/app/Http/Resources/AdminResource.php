<?php

namespace App\Http\Resources;

use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An admin account as other admins see it.
 *
 * @mixin Profile
 */
class AdminResource extends JsonResource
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
            /** `active` until the admin is removed. */
            'status' => $this->status,
        ];
    }
}
