"use client";

import { useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiPage } from "@readerops/core/api";
import { formatDateTime } from "@readerops/core/formatDate";
import {
  AUDIT_ACTIONS,
  NO_FILTERS,
  auditFilterError,
  auditLogPath,
  describeChanges,
  entityName,
  type AuditFilters,
  type AuditLogEntry,
} from "@/lib/auditLog";

const ACTION_LABELS = Object.fromEntries(
  AUDIT_ACTIONS.map(({ value, label }) => [value, label]),
);

/**
 * A-55: every add, change and removal of an audited record, newest first, 50 per page
 * (GET /api/admin/audit-logs). Filter by kind of change and by dates, both days included.
 * Read only: nothing here edits or deletes an entry (A-56).
 */
export function AuditLog() {
  const [typed, setTyped] = useState<AuditFilters>(NO_FILTERS);
  const [applied, setApplied] = useState<AuditFilters>(NO_FILTERS);
  const [page, setPage] = useState(1);
  const [dateError, setDateError] = useState<string>();
  const log = useApiData<ApiPage<AuditLogEntry>>(auditLogPath(applied, page));
  const meta = log.data?.meta;

  function apply(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const error = auditFilterError(typed);
    setDateError(error);
    if (error) return;
    setApplied(typed);
    setPage(1);
  }

  function clear() {
    setTyped(NO_FILTERS);
    setApplied(NO_FILTERS);
    setDateError(undefined);
    setPage(1);
  }

  const filtered = applied.action || applied.from || applied.to;

  return (
    <div className="flex flex-col gap-3">
      <Card>
        <form
          noValidate
          onSubmit={apply}
          className="grid gap-4 md:grid-cols-3 xl:grid-cols-[1fr_1fr_1fr_auto]"
        >
          <Select
            label="Kind of change"
            value={typed.action}
            onChange={(event) =>
              setTyped({
                ...typed,
                action: event.target.value as AuditFilters["action"],
              })
            }
          >
            <option value="">Any</option>
            {AUDIT_ACTIONS.map(({ value, label }) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </Select>
          <Input
            label="From"
            type="date"
            value={typed.from}
            onChange={(event) =>
              setTyped({ ...typed, from: event.target.value })
            }
          />
          <Input
            label="To"
            type="date"
            value={typed.to}
            onChange={(event) => setTyped({ ...typed, to: event.target.value })}
            error={dateError}
          />
          <div className="flex gap-3 self-end md:col-span-3 xl:col-span-1 xl:w-80">
            <Button type="submit" variant="tinted">
              Show changes
            </Button>
            {filtered && (
              <Button variant="tinted" onClick={clear}>
                Clear
              </Button>
            )}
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
        <LoadingState />
      ) : log.data.data.length === 0 ? (
        <EmptyState
          title={filtered ? "No changes match" : "No changes yet"}
          message={
            filtered
              ? "Try other dates or another kind of change."
              : "Changes to stock and settings show here."
          }
        />
      ) : (
        <ul
          aria-busy={log.loading || undefined}
          className="divide-y divide-border rounded-card border border-border bg-surface"
        >
          {log.data.data.map((entry) => (
            <AuditRow key={entry.id} entry={entry} />
          ))}
        </ul>
      )}

      {meta && meta.last_page > 1 && (
        <nav
          aria-label="Audit log pages"
          className="flex flex-col items-center gap-3 sm:flex-row sm:justify-between"
        >
          <p className="text-label text-ink-muted">
            Page {meta.current_page} of {meta.last_page} ({meta.total} changes)
          </p>
          <div className="flex w-full gap-3 sm:w-80">
            {meta.current_page > 1 && (
              <Button variant="tinted" onClick={() => setPage(page - 1)}>
                Newer
              </Button>
            )}
            {meta.current_page < meta.last_page && (
              <Button variant="tinted" onClick={() => setPage(page + 1)}>
                Older
              </Button>
            )}
          </div>
        </nav>
      )}
    </div>
  );
}

function AuditRow({ entry }: { entry: AuditLogEntry }) {
  const changes = describeChanges(entry);

  return (
    <li className="flex flex-col gap-2 px-4 py-3 md:flex-row md:gap-6">
      <div className="flex flex-col gap-0.5 md:w-56 md:shrink-0">
        <p className="font-semibold">
          {ACTION_LABELS[entry.action] ?? entry.action}:{" "}
          {entityName(entry.entity_type)} #{entry.entity_id}
        </p>
        <p className="text-label text-ink-muted">
          {formatDateTime(entry.created_at)}
        </p>
        <p className="text-label text-ink-muted">
          {/* Names need the admin list (#167); until then the id's start identifies the person. */}
          {entry.user_id
            ? `By user ${entry.user_id.slice(0, 8)}`
            : "By the system"}
        </p>
      </div>
      {changes.length > 0 && (
        <ul className="flex min-w-0 flex-col gap-0.5 text-label">
          {changes.map((change) => (
            <li key={change} className="break-words">
              {change}
            </li>
          ))}
        </ul>
      )}
    </li>
  );
}
