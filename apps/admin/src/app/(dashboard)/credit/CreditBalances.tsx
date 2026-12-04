"use client";

import Link from "next/link";
import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { SegmentedControl } from "@readerops/ui/SegmentedControl";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { StatTiles } from "@readerops/ui/StatTiles";
import type { ApiList } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatPesewas } from "@readerops/core/money";
import { creditStatus, type CreditBalance } from "@/lib/credit";

type Filter = "all" | "overdue";

/**
 * GET /api/admin/credit: every distributor, sorted by name, or only those who are late
 * (`?overdue=true`, A-65). The totals add up what is shown on screen.
 */
export function CreditBalances() {
  const [filter, setFilter] = useState<Filter>("all");
  const list = useApiData<ApiList<CreditBalance>>(
    filter === "overdue"
      ? "/api/admin/credit?overdue=true"
      : "/api/admin/credit",
  );
  const rows = list.data?.data;

  const owed = rows?.reduce((sum, row) => sum + row.balance_pesewas, 0) ?? 0;
  const late = rows?.filter((row) => row.overdue) ?? [];
  const lateTotal = late.reduce((sum, row) => sum + row.balance_pesewas, 0);

  return (
    <>
      {rows && filter === "all" && (
        <StatTiles
          className="grid-cols-1 sm:grid-cols-3"
          stats={[
            { value: formatPesewas(owed), label: "Owed in all" },
            { value: String(late.length), label: "Distributors overdue" },
            { value: formatPesewas(lateTotal), label: "Owed by them" },
          ]}
        />
      )}

      <section
        aria-labelledby="balances-heading"
        className="flex flex-col gap-3"
      >
        <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
          <h2 id="balances-heading" className="text-heading font-semibold">
            Balances
          </h2>
          <div className="sm:w-72">
            <SegmentedControl
              label="Show"
              options={[
                { value: "all", label: "Everyone" },
                { value: "overdue", label: "Overdue only" },
              ]}
              value={filter}
              onChange={setFilter}
            />
          </div>
        </div>

        {list.error ? (
          <ApiDataError
            title="Could not load balances"
            error={list.error}
            onRetry={list.reload}
          />
        ) : !rows ? (
          <LoadingState title="Loading balances…" />
        ) : rows.length === 0 ? (
          <EmptyState
            title={
              filter === "overdue" ? "Nobody is overdue" : "No distributors yet"
            }
            message={
              filter === "overdue"
                ? "Every distributor is paying on time."
                : "Balances show here once distributors are registered."
            }
          />
        ) : (
          <div className="overflow-x-auto rounded-card border border-border bg-surface">
            <table
              aria-busy={list.loading || undefined}
              className="w-full min-w-xl text-left tabular-nums"
            >
              <thead className="border-b border-border text-label text-ink-muted">
                <tr>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    Distributor
                  </th>
                  <th
                    scope="col"
                    className="px-4 py-3 text-right font-semibold"
                  >
                    Owes
                  </th>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    Next due
                  </th>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    Status
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border">
                {rows.map((row) => {
                  const status = creditStatus(row);
                  return (
                    <tr
                      key={row.distributor.id}
                      className={row.overdue ? "bg-danger-tint/40" : undefined}
                    >
                      <th scope="row" className="px-4 py-3 font-normal">
                        <Link
                          href={`/distributors/${row.distributor.id}#credit`}
                          className="font-semibold text-accent hover:underline"
                        >
                          {row.distributor.full_name}
                        </Link>
                      </th>
                      <td className="px-4 py-3 text-right font-semibold whitespace-nowrap">
                        {formatPesewas(row.balance_pesewas)}
                      </td>
                      <td className="px-4 py-3 whitespace-nowrap">
                        {formatDate(row.next_due_on) || (
                          <span className="text-ink-muted">Nothing due</span>
                        )}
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
      </section>
    </>
  );
}
