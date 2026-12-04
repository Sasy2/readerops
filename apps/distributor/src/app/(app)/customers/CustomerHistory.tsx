"use client";

import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { formatDate } from "@readerops/core/formatDate";
import { formatLensPower } from "@readerops/core/lensPower";
import {
  REFERRAL_STATUS,
  visitsFrom,
  type CustomerHistory as History,
  type Visit,
} from "@/lib/customer";
import { OUTCOME_TITLE } from "@/screening/outcomeText";

/**
 * D-07: GET /api/distributor/customers/{id}/history. Each visit with the outcome the server
 * decided and how any referral ended, newest first. Purchases join this with sales (#44).
 */
export function CustomerHistory({ customerId }: { customerId: number }) {
  const history = useApiData<{ data: History }>(
    `/api/distributor/customers/${customerId}/history`,
  );
  const visits = history.data ? visitsFrom(history.data.data) : null;

  return (
    <section aria-labelledby="visits-heading" className="flex flex-col gap-3">
      <h2 id="visits-heading" className="text-heading font-semibold">
        Past visits
      </h2>
      {history.error ? (
        <ApiDataError
          title="Could not load past visits"
          error={history.error}
          onRetry={history.reload}
        />
      ) : !visits ? (
        <LoadingState title="Loading past visits…" />
      ) : visits.length === 0 ? (
        <EmptyState
          title="No visits yet"
          message="Their near vision screenings will show here."
        />
      ) : (
        <ul className="divide-y divide-border rounded-card border border-border bg-surface">
          {visits.map((visit) => (
            <VisitRow
              key={visit.screening?.id ?? `referral-${visit.referral?.id}`}
              visit={visit}
            />
          ))}
        </ul>
      )}
    </section>
  );
}

function VisitRow({ visit: { screening, referral, date } }: { visit: Visit }) {
  const referralStatus = referral && REFERRAL_STATUS[referral.status];
  const title = !screening
    ? "Referral"
    : screening.outcome
      ? OUTCOME_TITLE[screening.outcome]
      : "Not checked by the server yet";

  return (
    <li className="flex flex-col gap-1 px-4 py-3">
      <div className="flex items-center justify-between gap-3">
        <p className="text-label text-ink-muted">{formatDate(date)}</p>
        {referralStatus && (
          <Badge tone={referralStatus.tone}>{referralStatus.label}</Badge>
        )}
      </div>
      <p className="font-semibold">{title}</p>
      {screening &&
        (screening.chosen_power !== null || !screening.served_by_me) && (
          <p className="flex flex-wrap gap-x-4 text-label text-ink-muted">
            {screening.chosen_power !== null && (
              <span className="tabular-nums">
                Power {formatLensPower(screening.chosen_power)}
              </span>
            )}
            {!screening.served_by_me && <span>By another distributor</span>}
          </p>
        )}
    </li>
  );
}
