"use client";

import Image from "next/image";
import { useRouter, useSearchParams } from "next/navigation";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { BoxIcon } from "@readerops/ui/icons";
import type { Allocation } from "@readerops/core/allocation";
import type { ApiList, ApiPage } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatLensPower } from "@readerops/core/lensPower";
import { idFromParam } from "@/lib/idParam";
import { totalPairs, type HeldStock } from "@/lib/myStock";
import { Delivery } from "./Delivery";
import { StockRequestView } from "./StockRequestView";
import { StockRequests } from "./StockRequests";

/**
 * The stock page: deliveries to confirm first (they block selling), then the glasses held by
 * lens power, then asking for more. A delivery (`?delivery=3`) or a request (`?request=7`) takes
 * over the page, one task per screen. It is read from the URL only, so a reload or the phone's
 * Back button keeps the right screen.
 */
export function Stock() {
  const router = useRouter();
  const params = useSearchParams();
  const deliveryId = idFromParam(params.get("delivery"));
  const requestId = idFromParam(params.get("request"));
  const deliveries = useApiData<ApiPage<Allocation>>(
    "/api/distributor/allocations?status=pending",
  );
  const stock = useApiData<ApiList<HeldStock>>("/api/distributor/stock");

  const back = () => router.push("/stock");

  if (deliveryId !== null) {
    return (
      <Delivery
        key={deliveryId}
        id={deliveryId}
        onBack={back}
        onConfirmed={() => {
          deliveries.reload();
          stock.reload();
          router.replace("/stock");
        }}
      />
    );
  }
  if (requestId !== null) {
    return <StockRequestView key={requestId} id={requestId} onBack={back} />;
  }

  return (
    <>
      <Deliveries
        deliveries={deliveries}
        onCheck={(allocation) =>
          router.push(`/stock?delivery=${allocation.id}`)
        }
      />
      <HeldStockList stock={stock} />
      <AskBanner />
      <StockRequests />
    </>
  );
}

/**
 * D-23: deliveries Eyecon sent that are not confirmed yet. Hidden while loading and when there
 * are none, so the page leads with what the distributor holds.
 */
function Deliveries({
  deliveries,
  onCheck,
}: {
  deliveries: ReturnType<typeof useApiData<ApiPage<Allocation>>>;
  onCheck: (allocation: Allocation) => void;
}) {
  if (deliveries.error) {
    return (
      <ApiDataError
        title="Could not load your deliveries"
        error={deliveries.error}
        onRetry={deliveries.reload}
      />
    );
  }
  const pending = deliveries.data?.data ?? [];
  if (pending.length === 0) return null;

  return (
    <section
      aria-labelledby="deliveries-heading"
      className="flex flex-col gap-3"
    >
      <h2 id="deliveries-heading" className="text-heading font-semibold">
        {pending.length === 1
          ? "A delivery to check"
          : `${pending.length} deliveries to check`}
      </h2>
      <ul className="flex flex-col gap-3">
        {pending.map((allocation) => (
          <li
            key={allocation.id}
            className="flex flex-col gap-4 rounded-sheet bg-surface p-gutter"
          >
            <div className="flex items-start gap-3">
              <span
                aria-hidden="true"
                className="flex size-12 shrink-0 items-center justify-center rounded-pill bg-apricot-tint text-[#a4521c]"
              >
                <BoxIcon className="size-5" />
              </span>
              <div className="flex flex-col">
                <h3 className="text-heading font-semibold">
                  {allocation.total_quantity}{" "}
                  {allocation.total_quantity === 1 ? "pair" : "pairs"} sent to
                  you
                </h3>
                <p className="text-label text-ink-muted">
                  Sent {formatDate(allocation.created_at)}. Pay by{" "}
                  {formatDate(allocation.repayment_due_on)}.
                </p>
              </div>
            </div>
            <ul className="divide-y divide-ink/5 rounded-card bg-surface/80">
              {allocation.lines.map((line) => (
                <li
                  key={line.lens_power}
                  className="flex items-baseline justify-between gap-3 px-4 py-2.5"
                >
                  <span className="font-semibold tabular-nums">
                    {formatLensPower(line.lens_power)}
                  </span>
                  <span className="tabular-nums">
                    {line.quantity} {line.quantity === 1 ? "pair" : "pairs"}
                  </span>
                </li>
              ))}
            </ul>
            {allocation.note && (
              <p className="text-label">Note from Eyecon: {allocation.note}</p>
            )}
            <Button onClick={() => onCheck(allocation)}>Check delivery</Button>
          </li>
        ))}
      </ul>
    </section>
  );
}

/**
 * D-22, D-25: every power held, as a tile each, two to a row; a power running low turns apricot
 * with the server's warning.
 */
function HeldStockList({
  stock,
}: {
  stock: ReturnType<typeof useApiData<ApiList<HeldStock>>>;
}) {
  const lines = stock.data?.data;

  return (
    <section aria-labelledby="held-heading" className="flex flex-col gap-3">
      <div className="flex items-baseline justify-between gap-3">
        <h2 id="held-heading" className="text-heading font-semibold">
          Your glasses
        </h2>
        {lines && lines.length > 0 && (
          <p className="text-label text-ink-muted tabular-nums">
            {totalPairs(lines)} pairs in all
          </p>
        )}
      </div>
      {stock.error ? (
        <ApiDataError
          title="Could not load your glasses"
          error={stock.error}
          onRetry={stock.reload}
        />
      ) : !lines ? (
        <LoadingState />
      ) : lines.length === 0 ? (
        <EmptyState
          title="No glasses yet"
          message="When Eyecon sends you stock and you confirm it, your glasses show here."
        />
      ) : (
        <ul
          aria-busy={stock.loading || undefined}
          className="grid grid-cols-2 gap-3"
        >
          {lines.map((line) => (
            <li
              key={line.lens_power}
              className={`flex flex-col gap-3 rounded-sheet p-4 ${line.low_stock ? "bg-apricot-tint" : "bg-surface"}`}
            >
              <span className="flex items-center gap-2.5">
                <span
                  aria-hidden="true"
                  className={`flex size-10 shrink-0 items-center justify-center rounded-pill ${line.low_stock ? "bg-surface text-[#a4521c]" : "bg-canvas text-accent"}`}
                >
                  <BoxIcon className="size-5" />
                </span>
                <span className="font-semibold tabular-nums">
                  {formatLensPower(line.lens_power)}
                </span>
              </span>
              <span className="text-[1.75rem] leading-none font-semibold tracking-[-0.02em] tabular-nums">
                {line.quantity}
                <span className="ml-1 text-body font-normal text-ink-muted">
                  {line.quantity === 1 ? "pair" : "pairs"}
                </span>
              </span>
              {line.low_stock && (
                <span className="self-start">
                  <Badge tone="warning">
                    {line.quantity === 0 ? "None left" : "Running low"}
                  </Badge>
                </span>
              )}
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}

/**
 * The references' help banner: a picture, one line and one small pill button. It jumps to the
 * request form below, for a distributor who is running out.
 */
function AskBanner() {
  return (
    <section
      aria-labelledby="ask-banner-heading"
      className="relative isolate flex min-h-36 flex-col justify-center gap-3 overflow-hidden rounded-sheet bg-apricot-tint p-5 pr-[45%]"
    >
      {/* A placeholder illustration until real photos are chosen. */}
      <Image
        src="/images/stock-hero.svg"
        alt=""
        fill
        unoptimized
        className="-z-10 [mask-image:linear-gradient(to_right,transparent_35%,black_60%)] object-cover object-right"
      />
      <div className="flex flex-col gap-0.5">
        <h2 id="ask-banner-heading" className="text-heading font-semibold">
          Running out?
        </h2>
        <p className="text-label text-ink-muted">Ask Eyecon for more pairs.</p>
      </div>
      <a
        href="#ask-heading"
        className="flex min-h-touch w-fit items-center rounded-pill bg-surface px-5 text-label font-semibold"
      >
        Ask for stock
      </a>
    </section>
  );
}
