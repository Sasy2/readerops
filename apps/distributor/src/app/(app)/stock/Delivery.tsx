"use client";

import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { Allocation } from "@readerops/core/allocation";
import { ApiError } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatLensPower } from "@readerops/core/lensPower";
import { ConfirmDelivery } from "./ConfirmDelivery";

/**
 * `/stock?delivery={id}` (D-23): GET /api/distributor/allocations/{id}. One still to confirm
 * opens the check; one already confirmed shows what arrived. Another distributor's delivery
 * (403, X-01) or an unknown one (404) cannot be opened.
 */
export function Delivery({
  id,
  onBack,
  onConfirmed,
}: {
  id: number;
  onBack: () => void;
  onConfirmed: () => void;
}) {
  const delivery = useApiData<{ data: Allocation }>(
    `/api/distributor/allocations/${id}`,
  );

  if (delivery.error) {
    const gone =
      delivery.error instanceof ApiError &&
      (delivery.error.code === "forbidden" ||
        delivery.error.code === "not_found");
    return gone ? (
      <EmptyState
        title="This delivery can't be opened"
        message="It is not one of your deliveries."
        action={
          <Button variant="tinted" onClick={onBack}>
            Back to stock
          </Button>
        }
      />
    ) : (
      <ApiDataError
        title="Could not load this delivery"
        error={delivery.error}
        onRetry={delivery.reload}
      />
    );
  }
  if (!delivery.data) return <LoadingState title="Loading the delivery…" />;

  const allocation = delivery.data.data;
  if (allocation.status === "pending") {
    return (
      <ConfirmDelivery
        allocation={allocation}
        onCancel={onBack}
        onDone={onConfirmed}
      />
    );
  }
  return <ConfirmedDelivery allocation={allocation} onBack={onBack} />;
}

/** A delivery already confirmed: what arrived of each power, and when. */
function ConfirmedDelivery({
  allocation,
  onBack,
}: {
  allocation: Allocation;
  onBack: () => void;
}) {
  return (
    <section aria-labelledby="delivery-heading" className="flex flex-col gap-4">
      <div className="flex flex-col gap-1">
        <h2 id="delivery-heading" className="text-heading font-semibold">
          Delivery confirmed
        </h2>
        <p className="text-ink-muted">
          Sent {formatDate(allocation.created_at)}. You confirmed it on{" "}
          {formatDate(allocation.confirmed_at)}. Pay by{" "}
          {formatDate(allocation.repayment_due_on)}.
        </p>
      </div>
      <ul className="divide-y divide-border rounded-card border border-border bg-surface">
        {allocation.lines.map((line) => {
          const arrived = line.received_quantity ?? 0;
          return (
            <li
              key={line.lens_power}
              className="flex items-baseline justify-between gap-3 px-4 py-3"
            >
              <span className="text-heading font-semibold tabular-nums">
                {formatLensPower(line.lens_power)}
              </span>
              <span className="flex flex-col items-end tabular-nums">
                <span className="font-semibold">
                  {arrived} {arrived === 1 ? "pair" : "pairs"} arrived
                </span>
                {arrived !== line.quantity && (
                  <span className="text-label text-ink-muted">
                    {line.quantity} sent
                  </span>
                )}
              </span>
            </li>
          );
        })}
      </ul>
      {allocation.note && (
        <p className="text-label">Note from Eyecon: {allocation.note}</p>
      )}
      <Button variant="tinted" onClick={onBack}>
        Back to stock
      </Button>
    </section>
  );
}
