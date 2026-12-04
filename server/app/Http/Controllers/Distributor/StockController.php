<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Resources\MyStockResource;
use App\Stock\StockLevels;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * A distributor sees the stock they hold (D-22) and which powers are running low (D-25).
 * Only their own (X-01).
 */
class StockController extends Controller
{
    public function __construct(private StockLevels $levels) {}

    /**
     * My stock.
     *
     * The pairs the signed-in distributor holds now, by lens power, lowest power first. Only
     * confirmed allocations count: pending ones are in `GET /api/distributor/allocations`.
     * Powers they have run out of are listed with `0`. `low_stock` is `true` when they hold
     * fewer pairs than the power's low-stock threshold.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // X-01: the owner always comes from the token.
        return MyStockResource::collection($this->levels->heldBy($request->user()->id));
    }
}
