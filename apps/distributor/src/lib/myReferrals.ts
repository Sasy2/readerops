/**
 * The referrals assigned to the signed-in distributor, and recording how a follow-up ended
 * (#111, A-46, A-47).
 *
 * Sample data until the server's #42 adds the distributor's endpoints. Referrals follow the
 * documented ReferralResource (docs/api.md > Referrals), and a follow-up records the same
 * outcome and note an admin closes one with; the page says nothing is sent yet.
 */
import type { Referral, ReferralStatus } from "@readerops/core/referral";

/** The server's limit on a close note (docs/api.md > Referrals). */
const MAX_NOTE = 255;

export type FollowUpForm = {
  outcome: Exclude<ReferralStatus, "open"> | "";
  note: string;
};
export type FollowUpErrors = Partial<Record<keyof FollowUpForm, string>>;

export const EMPTY_FOLLOW_UP: FollowUpForm = { outcome: "", note: "" };

/** Checks a follow-up before it is recorded. Empty when it can be recorded. */
export function validateFollowUp(form: FollowUpForm): FollowUpErrors {
  const errors: FollowUpErrors = {};
  if (!form.outcome) errors.outcome = "Choose how it ended";
  if (form.note.trim().length > MAX_NOTE)
    errors.note = "Use 255 characters or fewer";
  return errors;
}

// TODO(#42): replace with useApiData on the distributor's referrals endpoint #42 adds.
export function sampleMyReferrals(): Referral[] {
  const me = { id: "d-1", full_name: "You" };
  return [
    {
      id: 7,
      status: "open",
      days_open: 9,
      customer: { id: 42, name: "Ama Owusu", phone: "+233241234567" },
      reason: "red_flag",
      screened_by: me,
      assignee: me,
      assigned_at: "2026-11-26T09:00:00.000000Z",
      closed_at: null,
      close_note: null,
      created_at: "2026-11-25T10:05:02.000000Z",
    },
    {
      id: 9,
      status: "open",
      days_open: 2,
      customer: { id: 51, name: "Kwame Mensah", phone: "+233201112233" },
      reason: "distance_va",
      screened_by: me,
      assignee: me,
      assigned_at: "2026-12-02T11:00:00.000000Z",
      closed_at: null,
      close_note: null,
      created_at: "2026-12-02T10:30:00.000000Z",
    },
    {
      id: 11,
      status: "open",
      days_open: 0,
      customer: { id: 63, name: "Efua Asante", phone: "+233554445566" },
      reason: "no_fit",
      screened_by: me,
      assignee: me,
      assigned_at: "2026-12-04T12:00:00.000000Z",
      closed_at: null,
      close_note: null,
      created_at: "2026-12-04T11:40:00.000000Z",
    },
  ];
}
