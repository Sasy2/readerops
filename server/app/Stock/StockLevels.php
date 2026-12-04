<?php

namespace App\Stock;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Models\DistributorStock;
use App\Models\StoreStock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Read-only views of the stock: totals per lens power and the low-stock alert.
 */
class StockLevels
{
    /**
     * A-23: every lens power that is stocked or has a threshold, lowest power first.
     *
     * @return list<PowerTotal>
     */
    public function totals(): array
    {
        $store = StoreStock::all()->keyBy('lens_power');
        $distributors = DistributorStock::query()
            ->selectRaw('lens_power, SUM(quantity) AS quantity')
            ->groupBy('lens_power')
            ->get()
            ->keyBy('lens_power');

        $powers = $store->keys()->merge($distributors->keys())->unique()->sortBy(fn (string $power): float => (float) $power);

        return $powers->map(fn (string $power): PowerTotal => new PowerTotal(
            lensPower: $power,
            store: $store->get($power)?->quantity ?? 0,
            distributors: (int) ($distributors->get($power)?->quantity ?? 0),
            lowStockThreshold: $store->get($power)?->low_stock_threshold,
        ))->values()->all();
    }

    /**
     * D-22: the pairs one distributor holds, lowest power first, each with the store's
     * low-stock threshold for that power as `low_stock_threshold` (null when none is set).
     * Stock reaches a distributor only by confirming an allocation, so pending ones don't count.
     *
     * @return Collection<int, DistributorStock>
     */
    public function heldBy(string $distributorId): Collection
    {
        return DistributorStock::query()
            ->leftJoin('store_stock', 'store_stock.lens_power', '=', 'distributor_stock.lens_power')
            ->where('distributor_stock.distributor_id', $distributorId)
            ->select('distributor_stock.*', 'store_stock.low_stock_threshold')
            ->orderBy('distributor_stock.lens_power')
            ->get();
    }

    /**
     * A-25: active distributors holding fewer pairs of a lens power than its threshold (A-24),
     * fewest pairs first. Each row carries the threshold it is below as `low_stock_threshold`.
     *
     * Only powers a distributor has held appear: one who never had +3.00 is not listed for it.
     *
     * @return Collection<int, DistributorStock>
     */
    public function belowThreshold(): Collection
    {
        return DistributorStock::query()
            ->join('store_stock', 'store_stock.lens_power', '=', 'distributor_stock.lens_power')
            ->whereNotNull('store_stock.low_stock_threshold')
            ->whereColumn('distributor_stock.quantity', '<', 'store_stock.low_stock_threshold')
            ->whereHas('distributor', fn (Builder $query) => $query
                ->where('role', ProfileRole::Distributor)
                ->where('status', ProfileStatus::Active))
            ->select('distributor_stock.*', 'store_stock.low_stock_threshold')
            ->with('distributor')
            ->orderBy('distributor_stock.quantity')
            ->orderBy('distributor_stock.lens_power')
            ->get();
    }
}
