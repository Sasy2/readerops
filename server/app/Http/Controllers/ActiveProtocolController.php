<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProtocolVersionResource;
use App\Models\ProtocolVersion;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * The protocol screenings run under now (A-13), for distributors' phones and the admin
 * dashboard alike.
 */
class ActiveProtocolController extends Controller
{
    /**
     * Show the active protocol.
     *
     * Every number the screening uses: the ladder, thresholds, distances, timings, the
     * age-to-power table and the red-flag questions. The phone caches it and records its
     * `version` with each screening.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin or distributor
     * @throws ModelNotFoundException 404: no version has been published yet
     */
    public function __invoke(): ProtocolVersionResource
    {
        $active = ProtocolVersion::active() ?? throw (new ModelNotFoundException)->setModel(ProtocolVersion::class);

        return new ProtocolVersionResource($active, isActive: true);
    }
}
