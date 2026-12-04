"use client";

import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Pager } from "@readerops/ui/Pager";
import { SegmentedControl } from "@readerops/ui/SegmentedControl";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiPage } from "@readerops/core/api";
import {
  STATUS_FILTERS,
  type Referral,
  type ReferralStatus,
} from "@/lib/referrals";
import { useDistributorOptions } from "@/lib/useDistributorOptions";
import { ReferralCard } from "./ReferralCard";

/**
 * GET /api/admin/referrals?status=, 50 per page. Open referrals come longest waiting first
 * (the server's order, A-45). Assigning or closing one reloads the list.
 */
export function ReferralsBoard() {
  const [status, setStatus] = useState<ReferralStatus>("open");
  const [page, setPage] = useState(1);
  const list = useApiData<ApiPage<Referral>>(
    `/api/admin/referrals?status=${status}&page=${page}`,
  );
  const options = useDistributorOptions();
  const active =
    options.distributors?.filter((d) => d.status === "active") ?? [];
  const meta = list.data?.meta;

  function choose(next: ReferralStatus) {
    setStatus(next);
    setPage(1);
  }

  return (
    <section aria-labelledby="board-heading" className="flex flex-col gap-3">
      <h2 id="board-heading" className="sr-only">
        Referrals
      </h2>
      <div className="md:w-[32rem]">
        <SegmentedControl
          label="Show referrals"
          options={STATUS_FILTERS}
          value={status}
          onChange={choose}
        />
      </div>
      {meta && meta.total > 0 && (
        <p className="text-label text-ink-muted">
          {meta.total} {status} {meta.total === 1 ? "referral" : "referrals"}
          {status === "open" ? ", longest waiting first." : "."}
        </p>
      )}

      {list.error ? (
        <ApiDataError
          title="Could not load referrals"
          error={list.error}
          onRetry={list.reload}
        />
      ) : !list.data ? (
        <LoadingState title="Loading referrals…" />
      ) : list.data.data.length === 0 ? (
        <EmptyState
          title={
            status === "open" ? "No open referrals" : `No ${status} referrals`
          }
          message={
            status === "open"
              ? "Every referred customer has been followed up."
              : "Referrals closed this way show here."
          }
        />
      ) : (
        <ul
          aria-busy={list.loading || undefined}
          className="grid items-start gap-3 xl:grid-cols-2"
        >
          {list.data.data.map((referral) => (
            <li key={referral.id}>
              <ReferralCard
                referral={referral}
                distributors={active}
                distributorsError={options.error}
                onRetryDistributors={options.reload}
                onChanged={list.reload}
                linkToPage
              />
            </li>
          ))}
        </ul>
      )}

      {meta && (
        <Pager
          label="Referral pages"
          page={meta.current_page}
          lastPage={meta.last_page}
          onChange={setPage}
        />
      )}
    </section>
  );
}
