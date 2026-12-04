"use client";

import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Card } from "@readerops/ui/Card";
import { LoadingState } from "@readerops/ui/StateMessage";
import { StatTiles } from "@readerops/ui/StatTiles";
import type { ApiList } from "@readerops/core/api";
import {
  formatPairs,
  withEveryPower,
  type LowStock,
  type StockTotalsResponse,
} from "@/lib/stock";
import { LowStockList } from "./LowStockList";
import { ReceiveStockForm } from "./ReceiveStockForm";
import { AllocationsList } from "./AllocationsList";
import { StockRequestsList } from "./StockRequestsList";
import { StockTable } from "./StockTable";

/**
 * Everything on /stock that reads the store. A delivery or a new threshold reloads the totals
 * and the low-stock list, so what is shown always matches the server.
 */
export function StockStore() {
  const stock = useApiData<StockTotalsResponse>("/api/admin/stock");
  const low = useApiData<ApiList<LowStock>>("/api/admin/stock/low");

  function refresh() {
    stock.reload();
    low.reload();
  }

  return (
    <>
      <section aria-labelledby="totals-heading" className="flex flex-col gap-3">
        <h2 id="totals-heading" className="sr-only">
          Totals
        </h2>
        {stock.data ? (
          <StatTiles
            className="grid-cols-1 sm:grid-cols-3"
            stats={[
              {
                value: formatPairs(stock.data.totals.store),
                label: "In the store",
              },
              {
                value: formatPairs(stock.data.totals.distributors),
                label: "With distributors",
              },
              { value: formatPairs(stock.data.totals.total), label: "In all" },
            ]}
          />
        ) : stock.error ? (
          <ApiDataError
            title="Could not load stock"
            error={stock.error}
            onRetry={stock.reload}
          />
        ) : (
          <LoadingState title="Loading stock…" />
        )}
      </section>

      <section aria-labelledby="low-heading" className="flex flex-col gap-3">
        <div className="flex flex-col gap-1">
          <h2 id="low-heading" className="text-heading font-semibold">
            Distributors low on stock
          </h2>
          <p className="text-ink-muted">
            Anyone holding fewer pairs of a power than its alert level.
          </p>
        </div>
        {low.data ? (
          <LowStockList rows={low.data.data} />
        ) : low.error ? (
          <ApiDataError error={low.error} onRetry={low.reload} />
        ) : (
          <LoadingState />
        )}
      </section>

      <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-section xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <section
          aria-labelledby="powers-heading"
          className="flex flex-col gap-3"
        >
          <h2 id="powers-heading" className="text-heading font-semibold">
            Stock by lens power
          </h2>
          {stock.data && (
            <StockTable
              rows={withEveryPower(stock.data.data)}
              onSaved={refresh}
            />
          )}
        </section>

        <section
          aria-labelledby="receive-heading"
          className="flex flex-col gap-3"
        >
          <div className="flex flex-col gap-1">
            <h2 id="receive-heading" className="text-heading font-semibold">
              Receive stock
            </h2>
            <p className="text-ink-muted">
              Add a delivery to the store, one line per lens power.
            </p>
          </div>
          <Card>
            <ReceiveStockForm onReceived={refresh} />
          </Card>
        </section>
      </div>

      <section
        aria-labelledby="allocations-heading"
        className="flex flex-col gap-3"
      >
        <div className="flex flex-col gap-1">
          <h2 id="allocations-heading" className="text-heading font-semibold">
            Sent to distributors
          </h2>
          <p className="text-ink-muted">
            Stock stays in the store until the distributor confirms it arrived.
          </p>
        </div>
        <AllocationsList />
      </section>

      <StockRequestsList />
    </>
  );
}
