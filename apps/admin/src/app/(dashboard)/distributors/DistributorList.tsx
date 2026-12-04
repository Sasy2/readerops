"use client";

import Link from "next/link";
import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { Pager } from "@readerops/ui/Pager";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { ChevronRightIcon } from "@readerops/ui/icons";
import type { ApiPage } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import {
  distributorPlace,
  distributorStatus,
  type Distributor,
} from "@/lib/distributors";
import { formatPairs } from "@/lib/stock";

/**
 * GET /api/admin/distributors: everyone, active and deactivated, sorted by name, 50 per page.
 * The name links to the distributor's page; the whole row is not a link, so text can still be
 * selected and copied (a phone number, for example).
 */
export function DistributorList() {
  const [page, setPage] = useState(1);
  const list = useApiData<ApiPage<Distributor>>(
    `/api/admin/distributors?page=${page}`,
  );
  const meta = list.data?.meta;

  if (list.error) {
    return (
      <ApiDataError
        title="Could not load distributors"
        error={list.error}
        onRetry={list.reload}
      />
    );
  }
  if (!list.data) return <LoadingState title="Loading distributors…" />;

  if (list.data.data.length === 0) {
    return (
      <EmptyState
        title="No distributors yet"
        message="Register the first distributor to give them a login."
        action={
          <ButtonLink href="/distributors/new" variant="tinted">
            Register a distributor
          </ButtonLink>
        }
      />
    );
  }

  return (
    <section aria-labelledby="list-heading" className="flex flex-col gap-3">
      <h2 id="list-heading" className="text-heading font-semibold">
        {meta?.total} {meta?.total === 1 ? "distributor" : "distributors"}
      </h2>
      <div className="overflow-x-auto rounded-card border border-border bg-surface">
        <table
          aria-busy={list.loading || undefined}
          className="w-full min-w-3xl text-left tabular-nums"
        >
          <thead className="border-b border-border text-label text-ink-muted">
            <tr>
              <th scope="col" className="px-4 py-3 font-semibold">
                Name
              </th>
              <th scope="col" className="px-4 py-3 font-semibold">
                Region
              </th>
              <th scope="col" className="px-4 py-3 font-semibold">
                Status
              </th>
              <th scope="col" className="px-4 py-3 text-right font-semibold">
                Stock held
              </th>
              <th scope="col" className="px-4 py-3 font-semibold">
                Last active
              </th>
            </tr>
          </thead>
          <tbody className="divide-y divide-border">
            {list.data.data.map((distributor) => {
              const status = distributorStatus(distributor);
              return (
                <tr key={distributor.id} className="hover:bg-surface-subtle">
                  <th scope="row" className="px-4 py-2 font-normal">
                    <Link
                      href={`/distributors/${distributor.id}`}
                      className="group flex min-h-touch items-center gap-2"
                    >
                      <span className="flex flex-col">
                        <span className="font-semibold text-accent group-hover:underline">
                          {distributor.full_name}
                        </span>
                        <span className="text-label text-ink-muted">
                          {distributor.phone ?? "Email login"}
                        </span>
                      </span>
                      <ChevronRightIcon
                        aria-hidden="true"
                        className="ml-auto size-5 shrink-0 text-ink-subtle"
                      />
                    </Link>
                  </th>
                  <td className="px-4 py-2">{distributorPlace(distributor)}</td>
                  <td className="px-4 py-2">
                    <Badge tone={status.tone}>{status.label}</Badge>
                  </td>
                  <td className="px-4 py-2 text-right whitespace-nowrap">
                    {formatPairs(distributor.stock_held)}
                  </td>
                  <td className="px-4 py-2 whitespace-nowrap text-ink-muted">
                    {formatDate(distributor.last_activity_at) || "Not yet"}
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>
      {meta && (
        <Pager
          label="Distributor pages"
          page={meta.current_page}
          lastPage={meta.last_page}
          onChange={setPage}
        />
      )}
    </section>
  );
}
