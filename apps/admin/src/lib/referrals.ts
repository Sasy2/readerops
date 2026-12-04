/**
 * Referrals (#101, A-45 to A-47): customers the server referred to eye care, followed up by an
 * admin. Shapes follow docs/api.md > Referrals. Never show a diagnosis (S-75): only what
 * happened in the screening, in plain words.
 */

import type { BadgeTone } from "@readerops/ui/Badge";
import type { Referral, ReferralStatus } from "@readerops/core/referral";

export type { Referral, ReferralStatus };
export { CLOSING_OUTCOMES, referralReason } from "@readerops/core/referral";

/** The filters, open first (A-45). */
export const STATUS_FILTERS: { value: ReferralStatus; label: string }[] = [
  { value: "open", label: "Open" },
  { value: "completed", label: "Completed" },
  { value: "declined", label: "Declined" },
  { value: "unreachable", label: "Unreachable" },
];

/** "Waiting 9 days" while open; how it ended once closed. */
export function referralBadge(referral: Referral): {
  label: string;
  tone: BadgeTone;
} {
  if (referral.status === "open") {
    const { days_open: days } = referral;
    const label =
      days === 0
        ? "Raised today"
        : `Waiting ${days === 1 ? "1 day" : `${days} days`}`;
    return { label, tone: "warning" };
  }
  const tone: Record<Exclude<ReferralStatus, "open">, BadgeTone> = {
    completed: "success",
    declined: "neutral",
    unreachable: "neutral",
  };
  const label = STATUS_FILTERS.find(
    (filter) => filter.value === referral.status,
  )?.label;
  return { label: label ?? referral.status, tone: tone[referral.status] };
}

/** The customer as admins see them, saying so when their data was deleted (C-09). */
export function customerName(referral: Referral): string {
  return referral.customer.name ?? "Name deleted on request";
}
