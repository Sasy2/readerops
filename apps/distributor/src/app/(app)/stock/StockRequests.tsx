"use client";

import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiPage } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatLensPower } from "@readerops/core/lensPower";
import type { StockRequest } from "@readerops/core/stockRequest";
import { RequestStockForm } from "./RequestStockForm";

/**
 * D-24: the request form, then the signed-in distributor's own requests, newest first, 50 per
 * page (GET /api/distributor/stock-requests). Sending a request shows the first page again,
 * where it now is.
 */
export function StockRequests() {
  const [page, setPage] = useState(1);
  const requests = useApiData<ApiPage<StockRequest>>(
    `/api/distributor/stock-requests?page=${page}`,
  );
  const { reload } = requests;
  const meta = requests.data?.meta;

  function showNewest() {
    if (page === 1) reload();
    else setPage(1);
  }

  return (
    <>
      <RequestStockForm onSent={showNewest} />
      <section
        aria-labelledby="requests-heading"
        className="flex flex-col gap-3"
      >
        <h2 id="requests-heading" className="text-heading font-semibold">
          My requests
        </h2>

        {requests.error ? (
          <ApiDataError
            title="Could not load your requests"
            error={requests.error}
            onRetry={reload}
          />
        ) : !requests.data ? (
          <LoadingState />
        ) : requests.data.data.length === 0 ? (
          <EmptyState
            title="No requests yet"
            message="When you ask for more glasses, your request shows here."
          />
        ) : (
          <ul
            aria-busy={requests.loading || undefined}
            className="divide-y divide-border rounded-card border border-border bg-surface"
          >
            {requests.data.data.map((request) => (
              <li
                key={request.id}
                className="flex min-h-touch items-center justify-between gap-3 px-4 py-3"
              >
                <div className="flex min-w-0 flex-col">
                  <p className="font-semibold">
                    {request.quantity}{" "}
                    {request.quantity === 1 ? "pair" : "pairs"} of{" "}
                    {formatLensPower(request.lens_power)}
                  </p>
                  {request.note && (
                    <p className="text-label break-words text-ink-muted">
                      {request.note}
                    </p>
                  )}
                </div>
                <p className="shrink-0 text-label text-ink-muted">
                  {formatDate(request.created_at)}
                </p>
              </li>
            ))}
          </ul>
        )}

        {meta && meta.last_page > 1 && (
          <div className="flex gap-3">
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
        )}
      </section>
    </>
  );
}
