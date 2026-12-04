<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\StockRequestResource;
use App\Models\StockRequest;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Admins see what distributors have asked for (D-24).
 */
class StockRequestController extends Controller
{
    private const PER_PAGE = 50;

    /**
     * Stock requests.
     *
     * Every distributor's stock requests, newest first, 50 per page.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(): AnonymousResourceCollection
    {
        $requests = StockRequest::with('distributor')
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return StockRequestResource::collection($requests);
    }
}
