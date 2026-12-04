"use client";

import { useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { Pager } from "@readerops/ui/Pager";
import { Select } from "@readerops/ui/Select";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiList, ApiPage } from "@readerops/core/api";
import { formatDateTime, todayIso } from "@readerops/core/formatDate";
import type { Admin } from "@/lib/admins";
import {
  ACTIONS,
  NO_FILTERS,
  auditQuery,
  describeChanges,
  filterErrors,
  humanize,
  type AuditEntry,
  type AuditFilters,
} from "@/lib/auditLog";
import { useDistributorOptions } from "@/lib/useDistributorOptions";

/**
 * A-55: search the audit log by person, action and date (GET /api/admin/audit-logs, newest
 * first, 50 per page). The filters apply on Search, so typing a date does not reload every key.
 */
export function AuditLog() {
  const [draft, setDraft] = useState<AuditFilters>(NO_FILTERS);
  const [applied, setApplied] = useState<AuditFilters>(NO_FILTERS);
  const [page, setPage] = useState(1);
  const [errors, setErrors] = useState<{ to?: string }>({});
  const log = useApiData<ApiPage<AuditEntry>>(
    `/api/admin/audit-logs?${auditQuery(applied, page)}`,
  );
  const people = usePeople();
  const meta = log.data?.meta;

  function search(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const found = filterErrors(draft);
    setErrors(found);
    if (found.to) return;
    setApplied(draft);
    setPage(1);
  }

  function clear() {
    setDraft(NO_FILTERS);
    setApplied(NO_FILTERS);
    setErrors({});
    setPage(1);
  }

  function who(userId: string | null) {
    if (!userId) return "The system";
    return people.names.get(userId) ?? `User ${userId.slice(0, 8)}`;
  }

  return (
    <>
      <Card>
        <form
          noValidate
          onSubmit={search}
          role="search"
          aria-label="Search the audit log"
          className="grid items-end gap-4 md:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr_auto]"
        >
          <Select
            label="Who"
            value={draft.userId}
            onChange={(event) =>
              setDraft({ ...draft, userId: event.target.value })
            }
          >
            <option value="">Anyone</option>
            {people.options.map((person) => (
              <option key={person.id} value={person.id}>
                {person.label}
              </option>
            ))}
          </Select>
          <Select
            label="What they did"
            value={draft.action}
            onChange={(event) =>
              setDraft({
                ...draft,
                action: event.target.value as AuditFilters["action"],
              })
            }
          >
            <option value="">Anything</option>
            {ACTIONS.map((action) => (
              <option key={action.value} value={action.value}>
                {action.label}
              </option>
            ))}
          </Select>
          <Input
            label="From"
            type="date"
            max={todayIso()}
            value={draft.from}
            onChange={(event) =>
              setDraft({ ...draft, from: event.target.value })
            }
          />
          <Input
            label="To"
            type="date"
            max={todayIso()}
            value={draft.to}
            onChange={(event) => setDraft({ ...draft, to: event.target.value })}
            error={errors.to}
          />
          <div className="flex gap-3 md:col-span-2 xl:col-span-1 xl:w-64">
            <Button type="submit">Search</Button>
            <Button variant="tinted" onClick={clear}>
              Clear
            </Button>
          </div>
        </form>
      </Card>

      {log.error ? (
        <ApiDataError
          title="Could not load the audit log"
          error={log.error}
          onRetry={log.reload}
        />
      ) : !log.data ? (
        <LoadingState title="Loading changes…" />
      ) : log.data.data.length === 0 ? (
        <EmptyState
          title="No changes found"
          message={
            auditQuery(applied, 1) === auditQuery(NO_FILTERS, 1)
              ? "Changes show here as soon as anyone makes one."
              : "Nothing matches this search. Try fewer filters."
          }
        />
      ) : (
        <section
          aria-labelledby="results-heading"
          className="flex flex-col gap-3"
        >
          <h2 id="results-heading" className="text-heading font-semibold">
            {meta?.total} {meta?.total === 1 ? "change" : "changes"}, newest
            first
          </h2>
          <div className="overflow-x-auto rounded-card border border-border bg-surface">
            <table
              aria-busy={log.loading || undefined}
              className="w-full min-w-3xl text-left align-top"
            >
              <thead className="border-b border-border text-label text-ink-muted">
                <tr>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    When
                  </th>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    Who
                  </th>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    What
                  </th>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    Changes
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border">
                {log.data.data.map((entry) => (
                  <tr key={entry.id} className="align-top">
                    <td className="px-4 py-3 whitespace-nowrap tabular-nums">
                      {formatDateTime(entry.created_at)}
                    </td>
                    <td className="px-4 py-3">{who(entry.user_id)}</td>
                    <td className="px-4 py-3">
                      <span className="font-semibold">
                        {
                          ACTIONS.find(
                            (action) => action.value === entry.action,
                          )?.label
                        }
                      </span>{" "}
                      {humanize(entry.entity_type).toLowerCase()} #
                      {entry.entity_id}
                    </td>
                    <td className="px-4 py-3">
                      <ul className="flex flex-col gap-0.5 text-label break-words text-ink-muted">
                        {describeChanges(entry).map((line) => (
                          <li key={line}>{line}</li>
                        ))}
                      </ul>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      )}

      {meta && (
        <Pager
          label="Audit log pages"
          page={meta.current_page}
          lastPage={meta.last_page}
          onChange={setPage}
          previousLabel="Newer"
          nextLabel="Older"
        />
      )}
    </>
  );
}

/** Names for the people who make changes: admins and distributors, for the filter and the table. */
function usePeople() {
  const admins = useApiData<ApiList<Admin>>("/api/admin/admins");
  const { distributors } = useDistributorOptions();
  const options = [
    ...(admins.data?.data ?? []).map((admin) => ({
      id: admin.id,
      label: `${admin.full_name} (admin)`,
    })),
    ...(distributors ?? []).map((distributor) => ({
      id: distributor.id,
      label: `${distributor.full_name} (distributor)`,
    })),
  ];
  const names = new Map(options.map((person) => [person.id, person.label]));
  return { options, names };
}
