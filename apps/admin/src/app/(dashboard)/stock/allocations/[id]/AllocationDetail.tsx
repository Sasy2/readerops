"use client";

import Link from "next/link";
import type { ReactNode } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { Card } from "@readerops/ui/Card";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { ApiError } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatLensPower } from "@readerops/core/lensPower";
import { allocationStatus, type Allocation } from "@/lib/allocations";
import { formatPairs } from "@/lib/stock";

/**
 * GET /api/admin/allocations/{id}: who it went to, what was sent and, once confirmed, what
 * arrived. A-41: a line confirmed with a different number of pairs is marked.
 */
export function AllocationDetail({ id }: { id: string }) {
  const allocation = useApiData<{ data: Allocation }>(
    `/api/admin/allocations/${id}`,
  );

  if (allocation.error) {
    if (
      allocation.error instanceof ApiError &&
      allocation.error.code === "not_found"
    ) {
      return (
        <EmptyState
          title="Allocation not found"
          message="This link does not match any stock sent to a distributor."
          action={
            <ButtonLink href="/stock" variant="tinted">
              Stock
            </ButtonLink>
          }
        />
      );
    }
    return (
      <ApiDataError
        title="Could not load this allocation"
        error={allocation.error}
        onRetry={allocation.reload}
      />
    );
  }
  if (!allocation.data) return <LoadingState title="Loading allocation…" />;

  const sent = allocation.data.data;
  const status = allocationStatus(sent);
  const confirmed = sent.status === "confirmed";

  return (
    <>
      <div className="flex flex-wrap items-center gap-3">
        <h1 className="text-title font-semibold">
          {formatPairs(sent.total_quantity)} to {sent.distributor.full_name}
        </h1>
        <Badge tone={status.tone}>{status.label}</Badge>
        {sent.mismatch && <Badge tone="danger">Different from sent</Badge>}
      </div>

      <Card>
        <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
          <Fact term="Distributor">
            <Link
              href={`/distributors/${sent.distributor.id}`}
              className="text-accent hover:underline"
            >
              {sent.distributor.full_name}
            </Link>
          </Fact>
          <Fact term="Sent">{formatDate(sent.created_at)}</Fact>
          <Fact term="Confirmed">
            {confirmed ? (
              formatDate(sent.confirmed_at)
            ) : (
              <span className="text-warning">Not yet</span>
            )}
          </Fact>
          <Fact term="Pay by">{formatDate(sent.repayment_due_on)}</Fact>
          {sent.note && (
            <div className="flex flex-col gap-0.5 sm:col-span-2 lg:col-span-4">
              <dt className="text-label text-ink-muted">Note</dt>
              <dd className="break-words">{sent.note}</dd>
            </div>
          )}
        </dl>
      </Card>

      <section aria-labelledby="lines-heading" className="flex flex-col gap-3">
        <h2 id="lines-heading" className="text-heading font-semibold">
          Lens powers
        </h2>
        <div className="overflow-x-auto rounded-card border border-border bg-surface">
          <table className="w-full min-w-md text-left tabular-nums">
            <thead className="border-b border-border text-label text-ink-muted">
              <tr>
                <th scope="col" className="px-4 py-3 font-semibold">
                  Power
                </th>
                <th scope="col" className="px-4 py-3 text-right font-semibold">
                  Sent
                </th>
                <th scope="col" className="px-4 py-3 text-right font-semibold">
                  Arrived
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-border">
              {sent.lines.map((line) => {
                const differs =
                  line.received_quantity !== null &&
                  line.received_quantity !== line.quantity;
                return (
                  <tr
                    key={line.lens_power}
                    className={differs ? "bg-danger-tint" : undefined}
                  >
                    <th scope="row" className="px-4 py-3 font-semibold">
                      {formatLensPower(line.lens_power)}
                    </th>
                    <td className="px-4 py-3 text-right">
                      {formatPairs(line.quantity)}
                    </td>
                    <td className="px-4 py-3 text-right">
                      {line.received_quantity === null ? (
                        <span className="text-ink-muted">Not confirmed</span>
                      ) : (
                        <span className={differs ? "font-semibold" : ""}>
                          {formatPairs(line.received_quantity)}
                          {differs && (
                            <span className="text-danger">
                              {" "}
                              (
                              {line.received_quantity - line.quantity > 0
                                ? "+"
                                : ""}
                              {line.received_quantity - line.quantity})
                            </span>
                          )}
                        </span>
                      )}
                    </td>
                  </tr>
                );
              })}
            </tbody>
            <tfoot className="border-t border-border font-semibold">
              <tr>
                <th scope="row" className="px-4 py-3">
                  Total
                </th>
                <td className="px-4 py-3 text-right">
                  {formatPairs(sent.total_quantity)}
                </td>
                <td className="px-4 py-3 text-right">
                  {confirmed
                    ? formatPairs(
                        sent.lines.reduce(
                          (sum, line) => sum + (line.received_quantity ?? 0),
                          0,
                        ),
                      )
                    : "–"}
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </section>
    </>
  );
}

function Fact({ term, children }: { term: string; children: ReactNode }) {
  return (
    <div className="flex flex-col gap-0.5">
      <dt className="text-label text-ink-muted">{term}</dt>
      <dd className="font-semibold break-words">{children}</dd>
    </div>
  );
}
