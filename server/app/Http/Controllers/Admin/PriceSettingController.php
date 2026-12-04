<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePriceSettingsRequest;
use App\Http\Resources\PriceSettingResource;
use App\Models\PriceSetting;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;

/**
 * Admins set the money values sales, commission and stock credit use (A-15, A-16, A-17,
 * A-59). Each change is written to the audit log, which is its history (X-07).
 */
class PriceSettingController extends Controller
{
    /**
     * Show the price settings.
     *
     * The retail price, commission per verified sale, second-pair commission and unit cost,
     * in whole pesewas. Every value is `null` until an admin first sets them.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function show(): PriceSettingResource
    {
        return new PriceSettingResource(PriceSetting::current());
    }

    /**
     * Set the price settings.
     *
     * Send all four amounts, in whole pesewas. The change applies to sales and allocations
     * from now on, and the audit log records the old and new values.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function update(UpdatePriceSettingsRequest $request): JsonResponse
    {
        $settings = PriceSetting::current();
        $settings->fill($request->validated())->save();

        // Always 200: the first save creates the row, but to the client this URL is one
        // resource being replaced, not a new one (a resource answers 201 after a create).
        return (new PriceSettingResource($settings))->response()->setStatusCode(200);
    }
}
