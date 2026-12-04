"use client";

import Link from "next/link";
import type { ReactNode } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { LoadingState } from "@readerops/ui/StateMessage";
import { AlertIcon, BoxIcon, ChevronRightIcon } from "@readerops/ui/icons";
import type { Allocation } from "@readerops/core/allocation";
import type { ApiList, ApiPage } from "@readerops/core/api";
import { formatLensPower } from "@readerops/core/lensPower";
import { lowStock, totalPairs, type HeldStock } from "@/lib/myStock";

/**
 * The home's stock summary, after the references' summary card: a ring with how many powers are
 * well stocked, then deliveries to confirm (D-23), powers running low (D-25) and pairs held, all
 * from the server. It waits for both requests, so nothing reads "all good" before the server has
 * answered. The whole card opens /stock.
 */
export function StockSummary() {
  const deliveries = useApiData<ApiPage<Allocation>>(
    "/api/distributor/allocations?status=pending",
  );
  const stock = useApiData<ApiList<HeldStock>>("/api/distributor/stock");

  const error = deliveries.error ?? stock.error;
  if (error) {
    return (
      <Shell>
        <ApiDataError
          error={error}
          title="Could not load your stock"
          onRetry={() => {
            deliveries.reload();
            stock.reload();
          }}
        />
      </Shell>
    );
  }
  if (!deliveries.data || !stock.data) {
    return (
      <Shell>
        <LoadingState />
      </Shell>
    );
  }

  const lines = stock.data.data;
  const low = lowStock(lines);
  const toConfirm = deliveries.data.meta.total;
  const stocked = lines.length - low.length;

  return (
    <Link
      href="/stock"
      className="flex flex-col gap-4 rounded-sheet bg-surface p-5 transition-colors active:bg-accent-tint/40"
    >
      <span className="flex items-start justify-between gap-3">
        <span className="flex flex-col">
          <span className="flex items-center gap-2 text-heading font-semibold">
            <BoxIcon aria-hidden="true" className="size-5 text-accent" />
            Your stock
          </span>
          <span className="text-label text-ink-muted">
            {toConfirm || low.length
              ? "Some things need you."
              : "You're all set."}
          </span>
        </span>
        <span
          aria-hidden="true"
          className="flex size-10 items-center justify-center rounded-pill bg-canvas"
        >
          <ChevronRightIcon className="size-5" />
        </span>
      </span>

      <span className="flex items-center gap-5">
        <Ring done={stocked} total={lines.length} />
        <span className="flex flex-1 flex-col divide-y divide-ink/5">
          <Line
            label="Deliveries to check"
            value={String(toConfirm)}
            warn={toConfirm > 0}
          />
          <Line
            label="Running low"
            value={
              low[0]
                ? `${low.length} (${formatLensPower(low[0].lens_power)})`
                : "0"
            }
            warn={low.length > 0}
          />
          <Line label="Pairs held" value={String(totalPairs(lines))} />
        </span>
      </span>
    </Link>
  );
}

function Shell({ children }: { children: ReactNode }) {
  return <div className="rounded-sheet bg-surface">{children}</div>;
}

/** How many powers are well stocked, as a ring with the count in the middle. */
function Ring({ done, total }: { done: number; total: number }) {
  const radius = 34;
  const length = 2 * Math.PI * radius;
  const share = total > 0 ? done / total : 0;

  return (
    <span className="relative flex size-24 shrink-0 items-center justify-center">
      <svg
        viewBox="0 0 80 80"
        className="absolute inset-0 -rotate-90"
        aria-hidden="true"
      >
        <circle
          cx="40"
          cy="40"
          r={radius}
          fill="none"
          strokeWidth="7"
          className="stroke-accent-tint"
        />
        <circle
          cx="40"
          cy="40"
          r={radius}
          fill="none"
          strokeWidth="7"
          strokeLinecap="round"
          strokeDasharray={length}
          strokeDashoffset={length * (1 - share)}
          className="stroke-accent"
        />
      </svg>
      <span className="flex flex-col items-center leading-none">
        <span className="text-title font-semibold tabular-nums">{done}</span>
        <span className="mt-1 text-caption text-ink-muted">of {total}</span>
      </span>
      <span className="sr-only">
        {done} of {total} lens powers well stocked
      </span>
    </span>
  );
}

function Line({
  label,
  value,
  warn = false,
}: {
  label: string;
  value: string;
  warn?: boolean;
}) {
  return (
    <span className="flex items-center justify-between gap-3 py-2">
      <span className="flex items-center gap-1.5 text-label text-ink-muted">
        {warn && (
          <AlertIcon aria-hidden="true" className="size-4 text-[#a4521c]" />
        )}
        {label}
      </span>
      <span
        className={`font-semibold tabular-nums ${warn ? "text-[#a4521c]" : ""}`}
      >
        {value}
      </span>
    </span>
  );
}
