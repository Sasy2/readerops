<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReceiveStockRequest;
use App\Http\Requests\Admin\SetLowStockThresholdRequest;
use App\Http\Resources\LowStockResource;
use App\Http\Resources\StockMovementResource;
use App\Http\Resources\StockTotalResource;
use App\Http\Resources\StoreStockResource;
use App\Models\StoreStock;
use App\Stock\PowerTotal;
use App\Stock\StockLedger;
use App\Stock\StockLevels;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

/**
 * Eyecon's stock by lens power: receiving it (A-18), the totals (A-23), the low-stock
 * thresholds (A-24) and the distributors below them (A-25).
 */
class StockController extends Controller
{
    public function __construct(private StockLedger $ledger, private StockLevels $levels) {}

    /**
     * Stock totals by lens power.
     *
     * For each lens power: the pairs in Eyecon's store, with all distributors, and in all, plus
     * its low-stock threshold. Lowest power first. `totals` adds up every power.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(): AnonymousResourceCollection
    {
        $totals = $this->levels->totals();

        return StockTotalResource::collection($totals)->additional([
            'totals' => [
                'store' => array_sum(array_map(fn (PowerTotal $power): int => $power->store, $totals)),
                'distributors' => array_sum(array_map(fn (PowerTotal $power): int => $power->distributors, $totals)),
                'total' => array_sum(array_map(fn (PowerTotal $power): int => $power->total(), $totals)),
            ],
        ]);
    }

    /**
     * Record stock received.
     *
     * Adds a delivery to Eyecon's store, one line per lens power, all or nothing. Each line
     * writes a `received` stock movement, which is returned.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ValidationException 422: a line is missing, repeated or not a stocked power
     */
    public function receive(ReceiveStockRequest $request): JsonResponse
    {
        $movements = $this->ledger->receive($request->validated('items'), $request->validated('note'));

        return StockMovementResource::collection($movements)->response()->setStatusCode(201);
    }

    /**
     * Set a low-stock threshold.
     *
     * A distributor holding fewer pairs of this lens power than the threshold appears in the
     * low-stock alert. `null` turns the alert off for the power. The store quantity is unchanged.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ValidationException 422: not a stocked power, or not a whole number of pairs
     */
    public function setThreshold(SetLowStockThresholdRequest $request): JsonResponse
    {
        $stock = StoreStock::firstOrNew(['lens_power' => $request->validated('lens_power')]);
        $stock->low_stock_threshold = $request->validated('low_stock_threshold');
        $stock->save();

        // Always 200: a PUT that sets a value, even when it creates the power's store row.
        return (new StoreStockResource($stock))->response()->setStatusCode(200);
    }

    /**
     * Distributors low on stock.
     *
     * Every active distributor holding fewer pairs of a lens power than its threshold, fewest
     * pairs first. Empty when nobody is low.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function low(): AnonymousResourceCollection
    {
        return LowStockResource::collection($this->levels->belowThreshold());
    }
}
