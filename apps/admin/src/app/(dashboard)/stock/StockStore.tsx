"use client";

import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { LoadingState } from "@readerops/ui/StateMessage";
import type { ApiList } from "@readerops/core/api";
import { Figures, Panel } from "@/components/admin/Page";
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
      {stock.data ? (
        <Figures
          items={[
            {
              label: "In the store",
              value: formatPairs(stock.data.totals.store),
              note: "Ready to send to distributors",
            },
            {
              label: "With distributors",
              value: formatPairs(stock.data.totals.distributors),
              note: "Out in the communities",
            },
            {
              label: "In all",
              value: formatPairs(stock.data.totals.total),
            },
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

      <Panel
        id="low-heading"
        title="Distributors low on stock"
        description="Anyone holding fewer pairs of a power than its alert level."
        count={low.data?.data.length}
      >
        {low.data ? (
          <LowStockList rows={low.data.data} />
        ) : low.error ? (
          <ApiDataError error={low.error} onRetry={low.reload} />
        ) : (
          <LoadingState />
        )}
      </Panel>

      <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-section xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <Panel
          id="powers-heading"
          title="Stock by lens power"
          description="Set the alert level for each power here."
        >
          {stock.data && (
            <StockTable
              rows={withEveryPower(stock.data.data)}
              onSaved={refresh}
            />
          )}
        </Panel>

        <Panel
          id="receive-heading"
          title="Receive stock"
          description="Add a delivery to the store, one line per lens power."
        >
          <ReceiveStockForm onReceived={refresh} />
        </Panel>
      </div>

      <Panel
        id="allocations-heading"
        title="Sent to distributors"
        description="Stock stays in the store until the distributor confirms it arrived."
      >
        <AllocationsList />
      </Panel>

      <StockRequestsList />
    </>
  );
}
