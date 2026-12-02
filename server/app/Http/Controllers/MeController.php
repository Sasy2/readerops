<?php

namespace App\Http\Controllers;

use App\Http\Resources\MeResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

class MeController extends Controller
{
    /**
     * Who is signed in.
     *
     * The signed-in user's id, name, role and status, so the client knows which screens to
     * show. For a distributor it also includes their region and community.
     *
     * @throws AuthenticationException 401: no valid Supabase token (auth.supabase)
     * @throws AuthorizationException 403: no profile, or a deactivated one (auth.supabase)
     */
    public function __invoke(Request $request): MeResource
    {
        return new MeResource($request->user());
    }
}
