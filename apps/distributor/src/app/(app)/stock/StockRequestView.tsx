"use client";

import type { ReactNode } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { ApiError } from "@readerops/core/api";
import { formatDateTime } from "@readerops/core/formatDate";
import { formatLensPower } from "@readerops/core/lensPower";
import type { StockRequest } from "@readerops/core/stockRequest";

/**
 * `/stock?request={id}` (D-24): GET /api/distributor/stock-requests/{id}, one of your requests
 * in full. Another distributor's (403, X-01) or an unknown one (404) cannot be opened.
 */
export function StockRequestView({
  id,
  onBack,
}: {
  id: number;
  onBack: () => void;
}) {
  const request = useApiData<{ data: StockRequest }>(
    `/api/distributor/stock-requests/${id}`,
  );
  const back = (
    <Button variant="tinted" onClick={onBack}>
      Back to stock
    </Button>
  );

  if (request.error) {
    const gone =
      request.error instanceof ApiError &&
      (request.error.code === "forbidden" ||
        request.error.code === "not_found");
    return gone ? (
      <EmptyState
        title="This request can't be opened"
        message="It is not one of your requests."
        action={back}
      />
    ) : (
      <ApiDataError
        title="Could not load this request"
        error={request.error}
        onRetry={request.reload}
      />
    );
  }
  if (!request.data) return <LoadingState title="Loading the request…" />;

  const asked = request.data.data;
  return (
    <section aria-labelledby="request-heading" className="flex flex-col gap-4">
      <h2 id="request-heading" className="text-heading font-semibold">
        Your request
      </h2>
      <dl className="divide-y divide-border rounded-card border border-border bg-surface">
        <Row term="Lens power">{formatLensPower(asked.lens_power)}</Row>
        <Row term="Pairs">{asked.quantity}</Row>
        <Row term="Asked">{formatDateTime(asked.created_at)}</Row>
        {asked.note && <Row term="Note">{asked.note}</Row>}
      </dl>
      <p className="text-label text-ink-muted">
        Eyecon sends stock as a delivery. When it comes, check it on the Stock
        page.
      </p>
      {back}
    </section>
  );
}

function Row({ term, children }: { term: string; children: ReactNode }) {
  return (
    <div className="flex items-baseline justify-between gap-4 px-4 py-3">
      <dt className="text-ink-muted">{term}</dt>
      <dd className="text-right font-semibold break-words tabular-nums">
        {children}
      </dd>
    </div>
  );
}
