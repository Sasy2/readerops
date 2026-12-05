"use client";

import Link from "next/link";
import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { Input } from "@readerops/ui/Input";
import { Pager } from "@readerops/ui/Pager";
import { Select } from "@readerops/ui/Select";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiPage } from "@readerops/core/api";
import { formatDateTime, todayIso } from "@readerops/core/formatDate";
import { Panel } from "@/components/admin/Page";
import {
  FLAG_TYPES,
  NO_FILTERS,
  dateRangeError,
  describeFlag,
  flagLabel,
  qualityFlagsPath,
  type FlagFilters,
  type QualityFlag,
} from "@/lib/qualityFlags";
import { useDistributorOptions } from "@/lib/useDistributorOptions";

/**
 * GET /api/admin/quality-flags with its filters, 50 a page. Changing a filter goes back to page
 * one. A wrong date range is shown on the field and not sent, so the list never errors on it.
 */
export function QualityFlagList() {
  const [filters, setFilters] = useState<FlagFilters>(NO_FILTERS);
  const [page, setPage] = useState(1);
  const dateError = dateRangeError(filters);
  // Keep the last good request while the dates are wrong, instead of asking for a 422.
  const [path, setPath] = useState(qualityFlagsPath(NO_FILTERS, 1));
  const wanted = qualityFlagsPath(filters, page);
  if (!dateError && wanted !== path) setPath(wanted);
  const list = useApiData<ApiPage<QualityFlag>>(path);
  const filtered = Object.values(filters).some(Boolean);

  function change(next: Partial<FlagFilters>) {
    setFilters((current) => ({ ...current, ...next }));
    setPage(1);
  }

  return (
    <>
      <Filters filters={filters} dateError={dateError} onChange={change} />
      <Panel
        id="flags-heading"
        title="Flags"
        description="Newest first."
        count={list.data?.meta.total}
        action={
          filtered ? (
            <Button
              variant="tinted"
              onClick={() => change(NO_FILTERS)}
              className="sm:w-auto"
            >
              Clear filters
            </Button>
          ) : undefined
        }
      >
        {list.error ? (
          <ApiDataError
            title="Could not load flags"
            error={list.error}
            onRetry={list.reload}
          />
        ) : !list.data ? (
          <LoadingState title="Loading flags…" />
        ) : list.data.data.length === 0 ? (
          <EmptyState
            title={filtered ? "No flags match" : "No flags"}
            message={
              filtered
                ? "Try another type, distributor or dates."
                : "The checks have raised nothing to look at."
            }
          />
        ) : (
          <>
            <ul
              aria-busy={list.loading || undefined}
              className={`flex flex-col gap-3 transition-opacity ${list.loading ? "opacity-60" : ""}`}
            >
              {list.data.data.map((flag) => (
                <FlagCard key={flag.id} flag={flag} />
              ))}
            </ul>
            <Pager
              label="Flag pages"
              page={page}
              lastPage={list.data.meta.last_page}
              onChange={setPage}
            />
          </>
        )}
      </Panel>
    </>
  );
}

/** Type, distributor and the days the flag was raised, in one row above the list. */
function Filters({
  filters,
  dateError,
  onChange,
}: {
  filters: FlagFilters;
  dateError?: string;
  onChange: (next: Partial<FlagFilters>) => void;
}) {
  const { distributors, error } = useDistributorOptions();
  const [today] = useState(() => todayIso());

  return (
    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <Select
        label="Type"
        value={filters.type}
        onChange={(event) => onChange({ type: event.target.value })}
      >
        <option value="">All types</option>
        {FLAG_TYPES.map(({ group, types }) => (
          <optgroup key={group} label={group}>
            {types.map(({ type, label }) => (
              <option key={type} value={type}>
                {label}
              </option>
            ))}
          </optgroup>
        ))}
      </Select>
      <Select
        label="Distributor"
        value={filters.distributorId}
        disabled={!distributors}
        // A failed list only hides the choice; flags for everyone still show.
        hint={error ? "Could not load distributors" : undefined}
        onChange={(event) => onChange({ distributorId: event.target.value })}
      >
        <option value="">All distributors</option>
        {distributors?.map((distributor) => (
          <option key={distributor.id} value={distributor.id}>
            {distributor.full_name}
          </option>
        ))}
      </Select>
      <Input
        label="From"
        type="date"
        value={filters.from}
        max={today}
        onChange={(event) => onChange({ from: event.target.value })}
      />
      <Input
        label="To"
        type="date"
        value={filters.to}
        max={today}
        error={dateError}
        onChange={(event) => onChange({ to: event.target.value })}
      />
    </div>
  );
}

/** One flag: what it is, what was seen, who and when, and the screening if it is about one. */
function FlagCard({ flag }: { flag: QualityFlag }) {
  const aboutScreening = flag.screening_id !== null;

  return (
    <li className="flex flex-col gap-3 rounded-card bg-surface/70 p-4 sm:flex-row sm:items-center sm:justify-between">
      <div className="flex min-w-0 flex-col gap-1.5">
        <div className="flex flex-wrap items-center gap-2">
          <h3 className="font-semibold">{flagLabel(flag.type)}</h3>
          <Badge tone={aboutScreening ? "warning" : "info"}>
            {aboutScreening ? "One screening" : "Distributor pattern"}
          </Badge>
        </div>
        {describeFlag(flag).map((line) => (
          <p key={line} className="text-ink-muted">
            {line}
          </p>
        ))}
        <p className="text-label text-ink-subtle">
          {flag.distributor && (
            <>
              <Link
                href={`/distributors/${flag.distributor.id}`}
                className="font-semibold text-accent underline-offset-4 hover:underline"
              >
                {flag.distributor.full_name}
              </Link>
              {" · "}
            </>
          )}
          <time dateTime={flag.created_at}>
            {formatDateTime(flag.created_at)}
          </time>
        </p>
      </div>
      {aboutScreening && (
        <ButtonLink
          href={`/quality-flags/screenings/${flag.screening_id}`}
          variant="tinted"
          className="sm:w-auto sm:shrink-0"
        >
          Open screening
        </ButtonLink>
      )}
    </li>
  );
}
