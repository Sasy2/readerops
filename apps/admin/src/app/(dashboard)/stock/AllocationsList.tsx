"use client";

import Link from "next/link";
import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { Pager } from "@readerops/ui/Pager";
import { SegmentedControl } from "@readerops/ui/SegmentedControl";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiPage } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatLensPower } from "@readerops/core/lensPower";
import { allocationStatus, type Allocation } from "@/lib/allocations";
import { formatPairs } from "@/lib/stock";

type Filter = "pending" | "confirmed" | "all";

const FILTERS: { value: Filter; label: string }[] = [
  { value: "pending", label: "Not confirmed" },
  { value: "confirmed", label: "Confirmed" },
  { value: "all", label: "All" },
];

/**
 * A-20: stock sent to distributors, newest first, 50 per page (GET /api/admin/allocations).
 * Opens on the ones not yet confirmed, because those still need following up. With
 * `distributorId` it lists one distributor's allocations and drops the name column. The date
 * opens the allocation's own page.
 */
export function AllocationsList({ distributorId }: { distributorId?: string }) {
  const [filter, setFilter] = useState<Filter>("pending");
  const [page, setPage] = useState(1);
  const query = new URLSearchParams({ page: String(page) });
  if (filter !== "all") query.set("status", filter);
  if (distributorId) query.set("distributor_id", distributorId);
  const list = useApiData<ApiPage<Allocation>>(
    `/api/admin/allocations?${query}`,
  );
  const meta = list.data?.meta;

  function choose(next: Filter) {
    setFilter(next);
    setPage(1);
  }

  return (
    <div className="flex flex-col gap-3">
      <div className="sm:w-96">
        <SegmentedControl
          label="Show allocations"
          options={FILTERS}
          value={filter}
          onChange={choose}
        />
      </div>

      {list.error ? (
        <ApiDataError
          title="Could not load allocations"
          error={list.error}
          onRetry={list.reload}
        />
      ) : !list.data ? (
        <LoadingState />
      ) : list.data.data.length === 0 ? (
        <EmptyState
          title={
            filter === "pending"
              ? "Nothing waiting to be confirmed"
              : "No stock sent yet"
          }
          message={
            filter === "pending"
              ? "Every delivery has been confirmed."
              : "Stock you send to a distributor shows here."
          }
        />
      ) : (
        <div className="overflow-x-auto rounded-card border border-border bg-surface">
          <table
            aria-busy={list.loading || undefined}
            className="w-full min-w-2xl text-left tabular-nums"
          >
            <thead className="border-b border-border text-label text-ink-muted">
              <tr>
                <th scope="col" className="px-4 py-3 font-semibold">
                  Sent
                </th>
                {!distributorId && (
                  <th scope="col" className="px-4 py-3 font-semibold">
                    Distributor
                  </th>
                )}
                <th scope="col" className="px-4 py-3 font-semibold">
                  Powers
                </th>
                <th scope="col" className="px-4 py-3 text-right font-semibold">
                  Pairs
                </th>
                <th scope="col" className="px-4 py-3 font-semibold">
                  Pay by
                </th>
                <th scope="col" className="px-4 py-3 font-semibold">
                  Status
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-border">
              {list.data.data.map((allocation) => {
                const status = allocationStatus(allocation);
                return (
                  <tr key={allocation.id}>
                    <td className="px-4 py-3 whitespace-nowrap">
                      <Link
                        href={`/stock/allocations/${allocation.id}`}
                        className="font-semibold text-accent hover:underline"
                      >
                        {formatDate(allocation.created_at)}
                        <span className="sr-only">
                          , allocation {allocation.id}
                        </span>
                      </Link>
                    </td>
                    {!distributorId && (
                      <td className="px-4 py-3">
                        <Link
                          href={`/distributors/${allocation.distributor.id}`}
                          className="font-semibold text-accent hover:underline"
                        >
                          {allocation.distributor.full_name}
                        </Link>
                      </td>
                    )}
                    <td className="px-4 py-3 text-ink-muted">
                      {allocation.lines
                        .map(
                          (line) =>
                            `${formatLensPower(line.lens_power)} × ${line.received_quantity ?? line.quantity}`,
                        )
                        .join(", ")}
                    </td>
                    <td className="px-4 py-3 text-right whitespace-nowrap">
                      {formatPairs(allocation.total_quantity)}
                    </td>
                    <td className="px-4 py-3 whitespace-nowrap">
                      {formatDate(allocation.repayment_due_on)}
                    </td>
                    <td className="px-4 py-3">
                      <Badge tone={status.tone}>{status.label}</Badge>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      )}

      {meta && (
        <Pager
          label="Allocation pages"
          page={meta.current_page}
          lastPage={meta.last_page}
          onChange={setPage}
          previousLabel="Newer"
          nextLabel="Older"
        />
      )}
    </div>
  );
}
