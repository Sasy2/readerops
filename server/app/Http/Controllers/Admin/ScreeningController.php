<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminScreeningResource;
use App\Models\Screening;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Any screening, for an admin to inspect (A-36).
 */
class ScreeningController extends Controller
{
    /**
     * Show a screening.
     *
     * The whole record: the distributor, the customer (never their phone), the server's result
     * next to what the phone showed, the step times, calibration and every symbol shown, and
     * the quality flags it raised.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an admin
     * @throws ModelNotFoundException 404: no such screening
     */
    public function show(Screening $screening): AdminScreeningResource
    {
        return new AdminScreeningResource($screening->load(['distributor', 'customer', 'symbols', 'qualityFlags']));
    }
}
