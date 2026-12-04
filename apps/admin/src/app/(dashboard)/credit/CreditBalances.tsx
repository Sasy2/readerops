"use client";

import Link from "next/link";
import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { SegmentedControl } from "@readerops/ui/SegmentedControl";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiList } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatPesewas } from "@readerops/core/money";
import { creditStatus, type CreditBalance } from "@/lib/credit";
import { Figures, Panel } from "@/components/admin/Page";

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
        <Figures
          items={[
            {
              label: "Owed in all",
              value: formatPesewas(owed),
              note: "For stock already delivered",
            },
            {
              label: "Distributors overdue",
              value: String(late.length),
              note: late.length ? "Past their pay-by day" : "Everyone on time",
            },
            { label: "Owed by them", value: formatPesewas(lateTotal) },
          ]}
        />
      )}

      <Panel
        id="balances-heading"
        title="Balances"
        description="Open a distributor to see their history or record cash they paid."
        count={rows?.length}
        action={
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
        }
      >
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
          <div className="overflow-x-auto rounded-sheet bg-surface">
            <table
              aria-busy={list.loading || undefined}
              className="w-full min-w-xl text-left tabular-nums"
            >
              <thead className="bg-accent-tint/70 text-label text-accent-deep">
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
      </Panel>
    </>
  );
}
