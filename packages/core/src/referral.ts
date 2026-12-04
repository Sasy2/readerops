/**
 * Referrals (A-45 to A-47, S-26): customers the server referred to eye care, followed up by an
 * admin or the distributor they are assigned to. Shapes follow docs/api.md > Referrals. Never
 * show a diagnosis (S-75): only what happened in the screening, in plain words.
 */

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

/** A-47: how a referral can end, with what each means. */
export const CLOSING_OUTCOMES: {
  value: Exclude<ReferralStatus, "open">;
  label: string;
}[] = [
  { value: "completed", label: "Completed: they saw an eye care professional" },
  { value: "declined", label: "Declined: they chose not to go" },
  { value: "unreachable", label: "Unreachable: we could not reach them" },
];

/** Why the screening referred them, in plain words. Never a diagnosis (S-75). */
const REASONS: Record<string, string> = {
  below_min_age: "Younger than the minimum age",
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
