"use client";

import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { LoadingState } from "@readerops/ui/StateMessage";
import type { ApiList } from "@readerops/core/api";
import { formatLensPower } from "@readerops/core/lensPower";
import type { HeldStock } from "@/lib/distributors";
import { formatPairs } from "@/lib/stock";

/**
 * A-22: the pairs a distributor holds now, by lens power (GET /api/admin/distributors/{id}/stock).
 * Only confirmed allocations count. A power they have run out of shows 0, so it stands out.
 */
export function HeldStockList({ distributorId }: { distributorId: string }) {
  const stock = useApiData<ApiList<HeldStock>>(
    `/api/admin/distributors/${distributorId}/stock`,
  );
  const rows = stock.data?.data;
  const total = rows?.reduce((sum, row) => sum + row.quantity, 0) ?? 0;

  return (
    <section aria-labelledby="held-heading" className="flex flex-col gap-3">
      <div className="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div className="flex flex-col gap-1">
          <h2 id="held-heading" className="text-heading font-semibold">
            Stock they hold
          </h2>
          <p className="text-ink-muted">
            {rows && rows.length > 0
              ? `${formatPairs(total)} in all. Deliveries count once they confirm them.`
              : "Deliveries count once they confirm them."}
          </p>
        </div>
        {total > 0 && (
          // #97: stock in their hands comes back to the store, or is written off.
          <div className="grid grid-cols-2 gap-3 md:w-96">
            <ButtonLink
              href={`/stock/return?distributor=${distributorId}`}
              variant="tinted"
            >
              Record a return
            </ButtonLink>
            <ButtonLink
              href={`/stock/write-off?distributor=${distributorId}`}
              variant="tinted"
            >
              Write off
            </ButtonLink>
          </div>
        )}
      </div>
      {stock.error ? (
        <ApiDataError
          title="Could not load their stock"
          error={stock.error}
          onRetry={stock.reload}
        />
      ) : !rows ? (
        <LoadingState />
      ) : rows.length === 0 ? (
        <p className="rounded-card border border-border bg-surface px-4 py-3 text-ink-muted">
          They hold no stock yet.
        </p>
      ) : (
        <ul className="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
          {rows.map((row) => (
            <li
              key={row.lens_power}
              className="flex flex-col rounded-card border border-border bg-surface px-4 py-3 tabular-nums"
            >
              <span className="text-label text-ink-muted">
                {formatLensPower(row.lens_power)}
              </span>
              <span
                className={`text-heading font-semibold ${row.quantity === 0 ? "text-warning" : ""}`}
              >
                {formatPairs(row.quantity)}
              </span>
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}
