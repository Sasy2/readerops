"use client";

import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Pager } from "@readerops/ui/Pager";
import { Select } from "@readerops/ui/Select";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiPage } from "@readerops/core/api";
import { formatDateTime } from "@readerops/core/formatDate";
import {
  NO_SMS_FILTERS,
  SMS_STATUSES,
  smsQuery,
  smsRecipient,
  smsStatus,
  type SmsFilters,
  type SmsMessage,
} from "@/lib/smsMessages";
import { TEMPLATE_KEYS, templateTitle } from "@/lib/smsTemplates";
import { useDistributorOptions } from "@/lib/useDistributorOptions";

/**
 * A-58: GET /api/admin/sms-messages, newest first, 50 per page. With two filters, each applies
 * as soon as it is chosen.
 */
export function SmsLog() {
  const [filters, setFilters] = useState<SmsFilters>(NO_SMS_FILTERS);
  const [page, setPage] = useState(1);
  const log = useApiData<ApiPage<SmsMessage>>(
    `/api/admin/sms-messages?${smsQuery(filters, page)}`,
  );
  const { distributors } = useDistributorOptions();
  const names = new Map(
    (distributors ?? []).map((person) => [person.id, person.full_name]),
  );
  const filtered = filters.status !== "" || filters.template !== "";
  const meta = log.data?.meta;

  function filter(next: Partial<SmsFilters>) {
    setFilters((current) => ({ ...current, ...next }));
    setPage(1);
  }

  return (
    <>
      <Card>
        <div
          role="search"
          aria-label="Filter the SMS log"
          className="grid items-end gap-4 md:grid-cols-[1fr_1fr_auto]"
        >
          <Select
            label="Message"
            value={filters.template}
            onChange={(event) => filter({ template: event.target.value })}
          >
            <option value="">All messages</option>
            {TEMPLATE_KEYS.map((key) => (
              <option key={key} value={key}>
                {templateTitle(key).title}
              </option>
            ))}
          </Select>
          <Select
            label="Status"
            value={filters.status}
            onChange={(event) =>
              filter({ status: event.target.value as SmsFilters["status"] })
            }
          >
            <option value="">Any status</option>
            {SMS_STATUSES.map((status) => (
              <option key={status.value} value={status.value}>
                {status.label}
              </option>
            ))}
          </Select>
          {filtered && (
            <div className="md:w-40">
              <Button
                variant="tinted"
                onClick={() => {
                  setFilters(NO_SMS_FILTERS);
                  setPage(1);
                }}
              >
                Clear
              </Button>
            </div>
          )}
        </div>
      </Card>

      {log.error ? (
        <ApiDataError
          title="Could not load the SMS log"
          error={log.error}
          onRetry={log.reload}
        />
      ) : !log.data ? (
        <LoadingState title="Loading messages…" />
      ) : log.data.data.length === 0 ? (
        <EmptyState
          title={filtered ? "No messages match" : "No messages sent yet"}
          message={
            filtered
              ? "Try another message or status, or clear the filters."
              : "Receipts, referrals and reminders show here once they are sent."
          }
        />
      ) : (
        <section aria-labelledby="sms-heading" className="flex flex-col gap-3">
          <h2 id="sms-heading" className="text-heading font-semibold">
            {meta?.total} {meta?.total === 1 ? "message" : "messages"}, newest
            first
          </h2>
          <div className="overflow-x-auto rounded-card border border-border bg-surface">
            <table
              aria-busy={log.loading || undefined}
              className="w-full min-w-2xl text-left"
            >
              <thead className="border-b border-border text-label text-ink-muted">
                <tr>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    When
                  </th>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    Message
                  </th>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    To
                  </th>
                  <th scope="col" className="px-4 py-3 font-semibold">
                    Status
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border">
                {log.data.data.map((message) => {
                  const status = smsStatus(message.status);
                  return (
                    <tr key={message.id}>
                      <td className="px-4 py-3 whitespace-nowrap tabular-nums">
                        {formatDateTime(message.sent_at ?? message.created_at)}
                      </td>
                      <td className="px-4 py-3 font-semibold">
                        {templateTitle(message.template).title}
                      </td>
                      <td className="px-4 py-3">
                        {smsRecipient(message, names)}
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
        </section>
      )}

      {meta && (
        <Pager
          label="SMS log pages"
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
