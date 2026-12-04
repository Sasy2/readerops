/**
 * The SMS log (#232, A-58): every message the server sent, with its delivery status. Shapes
 * follow docs/api.md > GET /api/admin/sms-messages. Only who it went to is shown, never the
 * phone number (X-14).
 */

import type { BadgeTone } from "@readerops/ui/Badge";

export type SmsStatus = "pending" | "sent" | "failed";

export type SmsMessage = {
  id: string;
  /** A template key, e.g. "receipt". */
  template: string;
  recipient_type: "customer" | "distributor";
  /** A customer id, or a distributor's user id. */
  recipient_id: string;
  status: SmsStatus;
  /** How it was sent: "log" while no SMS provider is set up. */
  driver: string;
  sent_at: string | null;
  created_at: string;
};

export type SmsFilters = { status: SmsStatus | ""; template: string };

export const NO_SMS_FILTERS: SmsFilters = { status: "", template: "" };

export const SMS_STATUSES: {
  value: SmsStatus;
  label: string;
  tone: BadgeTone;
}[] = [
  { value: "sent", label: "Sent", tone: "success" },
  { value: "pending", label: "Waiting to send", tone: "warning" },
  { value: "failed", label: "Failed", tone: "danger" },
];

/** The query for GET /api/admin/sms-messages: only the filters that are set. */
export function smsQuery(filters: SmsFilters, page: number): string {
  const query = new URLSearchParams({ page: String(page) });
  if (filters.status) query.set("status", filters.status);
  if (filters.template) query.set("template", filters.template);
  return query.toString();
}

export function smsStatus(status: SmsStatus): {
  label: string;
  tone: BadgeTone;
} {
  const option = SMS_STATUSES.find((each) => each.value === status);
  return option
    ? { label: option.label, tone: option.tone }
    : { label: status, tone: "neutral" };
}

/**
 * Who a message went to, in words: a distributor by name when it is known, a customer by their
 * number in ReaderOps (their phone is never shown).
 */
export function smsRecipient(
  message: SmsMessage,
  distributorNames: Map<string, string>,
): string {
  if (message.recipient_type === "distributor") {
    return distributorNames.get(message.recipient_id) ?? "A distributor";
  }
  return `Customer ${message.recipient_id}`;
}
