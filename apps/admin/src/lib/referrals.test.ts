import { describe, expect, it } from "vitest";
import {
  customerName,
  referralBadge,
  referralReason,
  type Referral,
} from "./referrals";

const referral: Referral = {
  id: 7,
  status: "open",
  days_open: 9,
  customer: { id: 42, name: "Ama Owusu", phone: "+233241234567" },
  reason: "red_flag",
  screened_by: { id: "e6253f9f", full_name: "Kofi Asante" },
  assignee: null,
  assigned_at: null,
  closed_at: null,
  close_note: null,
  created_at: "2026-11-25T10:05:02Z",
};

describe("referralBadge (#101, A-45)", () => {
  it("shows how long an open referral has waited", () => {
    expect(referralBadge(referral)).toEqual({
      label: "Waiting 9 days",
      tone: "warning",
    });
    expect(referralBadge({ ...referral, days_open: 1 }).label).toBe(
      "Waiting 1 day",
    );
    expect(referralBadge({ ...referral, days_open: 0 }).label).toBe(
      "Raised today",
    );
  });

  it("shows how a closed referral ended (A-47)", () => {
    expect(referralBadge({ ...referral, status: "completed" })).toEqual({
      label: "Completed",
      tone: "success",
    });
  });
});

describe("referralReason (S-75)", () => {
  it("uses plain words, and falls back to the code", () => {
    expect(referralReason("red_flag")).toBe("Said yes to a health question");
    expect(referralReason("something_new")).toBe("something new");
  });
});

describe("customerName (C-09)", () => {
  it("says when the name was deleted", () => {
    expect(
      customerName({
        ...referral,
        customer: { id: 42, name: null, phone: null },
      }),
    ).toBe("Name deleted on request");
  });
});
