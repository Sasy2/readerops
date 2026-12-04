<?php

namespace App\Http\Resources;

use App\Auth\SupabaseLogin;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An admin account as other admins see it (A-52, A-53).
 *
 * @mixin Profile
 */
class AdminResource extends JsonResource
{
    /**
     * @param  Profile  $resource
     * @param  SupabaseLogin  $login  the email and invite state, which only Supabase holds
     */
    public function __construct($resource, private SupabaseLogin $login)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** The Supabase user id. */
            'id' => $this->id,
            'full_name' => $this->full_name,
            /**
             * Empty only if the Supabase login is gone.
             *
             * @var string|null
             */
            'email' => $this->login->email,
            'role' => $this->role,
            /**
             * `invited` until they first sign in through the invite link.
             *
             * @var 'invited'|'active'
             */
            'status' => $this->login->invited ? 'invited' : 'active',
            /** The signed-in admin. They cannot remove themselves (409). */
            'is_me' => $this->resource->is($request->user()),
        ];
    }
}
