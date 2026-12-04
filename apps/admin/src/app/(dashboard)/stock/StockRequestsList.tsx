"use client";

import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiPage } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatLensPower } from "@readerops/core/lensPower";
import type { StockRequest } from "@readerops/core/stockRequest";
import { formatPairs } from "@/lib/stock";

/**
 * D-24: what distributors have asked for, newest first, 50 per page
 * (GET /api/admin/stock-requests). Read only: stock is sent with an allocation (#96).
 */
export function StockRequestsList() {
  const [page, setPage] = useState(1);
  const requests = useApiData<ApiPage<StockRequest>>(
    `/api/admin/stock-requests?page=${page}`,
  );
  const meta = requests.data?.meta;

  return (
    <section aria-labelledby="requests-heading" className="flex flex-col gap-3">
      <div className="flex flex-col gap-1">
        <h2 id="requests-heading" className="text-heading font-semibold">
          Stock requests
        </h2>
        <p className="text-ink-muted">
          {meta && meta.total > 0
            ? `${meta.total} ${meta.total === 1 ? "request" : "requests"} from distributors, newest first.`
            : "What distributors have asked for, newest first."}
        </p>
      </div>

      {requests.error ? (
        <ApiDataError
          title="Could not load stock requests"
          error={requests.error}
          onRetry={requests.reload}
        />
      ) : !requests.data ? (
        <LoadingState />
      ) : requests.data.data.length === 0 ? (
        <EmptyState
          title="No stock requests yet"
          message="When a distributor asks for more stock, it shows here."
        />
      ) : (
        <div className="overflow-x-auto rounded-card border border-border bg-surface">
          <table
            aria-busy={requests.loading || undefined}
            className="w-full min-w-[36rem] text-left tabular-nums"
          >
            <thead className="border-b border-border text-label text-ink-muted">
              <tr>
                <th scope="col" className="px-4 py-3 font-semibold">
                  Date
                </th>
                <th scope="col" className="px-4 py-3 font-semibold">
                  Distributor
                </th>
                <th scope="col" className="px-4 py-3 font-semibold">
                  Power
                </th>
                <th scope="col" className="px-4 py-3 text-right font-semibold">
                  Asked for
                </th>
                <th scope="col" className="px-4 py-3 font-semibold">
                  Note
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-border">
              {requests.data.data.map((request) => (
                <tr key={request.id}>
                  <td className="px-4 py-3 whitespace-nowrap">
                    {formatDate(request.created_at)}
                  </td>
                  <td className="px-4 py-3 font-semibold">
                    {request.distributor.full_name}
                  </td>
                  <td className="px-4 py-3">
                    {formatLensPower(request.lens_power)}
                  </td>
                  <td className="px-4 py-3 text-right whitespace-nowrap">
                    {formatPairs(request.quantity)}
                  </td>
                  <td className="px-4 py-3 text-ink-muted">
                    {request.note || "None"}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {meta && meta.last_page > 1 && (
        <nav
          aria-label="Stock request pages"
          className="flex flex-col items-center gap-3 sm:flex-row sm:justify-between"
        >
          <p className="text-label text-ink-muted">
            Page {meta.current_page} of {meta.last_page}
          </p>
          <div className="flex w-full gap-3 sm:w-80">
            {meta.current_page > 1 && (
              <Button variant="tinted" onClick={() => setPage(page - 1)}>
                Newer
              </Button>
            )}
            {meta.current_page < meta.last_page && (
              <Button variant="tinted" onClick={() => setPage(page + 1)}>
                Older
              </Button>
            )}
          </div>
        </nav>
      )}
    </section>
  );
}
