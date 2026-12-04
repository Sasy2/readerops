/**
 * Referrals (#101, A-45 to A-47): customers the server referred to eye care, followed up by an
 * admin. Shapes follow docs/api.md > Referrals. Never show a diagnosis (S-75): only what
 * happened in the screening, in plain words.
 */

import type { BadgeTone } from "@readerops/ui/Badge";

export type ReferralStatus = "open" | "completed" | "declined" | "unreachable";

/** ReferralResource. Customer name and phone are null after their data is deleted (#29). */
export type Referral = {
  id: number;
  status: ReferralStatus;
  days_open: number;
  customer: { id: number; name: string | null; phone: string | null };
  reason: string;
  screened_by: { id: string; full_name: string } | null;
  assignee: { id: string; full_name: string } | null;
  assigned_at: string | null;
  closed_at: string | null;
  close_note: string | null;
  created_at: string;
};

/** The filters, open first (A-45). */
export const STATUS_FILTERS: { value: ReferralStatus; label: string }[] = [
  { value: "open", label: "Open" },
  { value: "completed", label: "Completed" },
  { value: "declined", label: "Declined" },
  { value: "unreachable", label: "Unreachable" },
];

/** A-47: how a referral can end, with what each means. */
export const CLOSING_OUTCOMES: {
  value: Exclude<ReferralStatus, "open">;
  label: string;
}[] = [
  { value: "completed", label: "Completed: they saw an eye care professional" },
  { value: "declined", label: "Declined: they chose not to go" },
  { value: "unreachable", label: "Unreachable: we could not reach them" },
];

/** Why the screening referred them, in an admin's words. Never a diagnosis (S-75). */
const REASONS: Record<string, string> = {
  red_flag: "Said yes to a health question",
  distance_va: "Did not pass the distance check",
  no_level_passed: "Could not read the largest symbols",
  no_fit: "No trial power gave clear reading",
  walk_away: "The power they need was not in stock",
  outside_age_table: "No starting power for their age",
};

export function referralReason(reason: string): string {
  return REASONS[reason] ?? reason.replaceAll("_", " ");
}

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
