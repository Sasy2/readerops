import { describe, expect, it } from "vitest";
import {
  REFERENCE_MAX_LENGTH,
  buildPayoutCsv,
  formatMonth,
  payoutMonths,
  payoutTotals,
  readPayment,
  statementStatus,
  type PayoutStatement,
} from "./payouts";

const statement = (
  overrides: Partial<PayoutStatement> = {},
): PayoutStatement => ({
  id: "s1",
  month: "2026-11",
  distributor: { id: "d1", full_name: "Abena Owusu", phone: "0241234567" },
  verified_pesewas: 12000,
  pending_pesewas: 0,
  sales_count: 12,
  status: "unpaid",
  paid_on: null,
  payment_reference: null,
  ...overrides,
});

describe("buildPayoutCsv (#102, A-50)", () => {
  it("lists unpaid statements with something to pay, amounts in cedis", () => {
    const csv = buildPayoutCsv("2026-11", [
      statement(),
      statement({ id: "s2", status: "paid", paid_on: "2026-12-05" }),
      statement({ id: "s3", verified_pesewas: 0 }),
    ]);

    expect(csv.filename).toBe("readerops-payouts-2026-11.csv");
    expect(csv.text).toBe(
      "Distributor,Phone,Amount (GHS)\r\nAbena Owusu,0241234567,120.00\r\n",
    );
  });

  it("quotes commas and quotes, and never lets a name run as a formula", () => {
    const csv = buildPayoutCsv("2026-11", [
      statement({
        distributor: { id: "d1", full_name: 'Ama "A", Mensah', phone: "1" },
      }),
      statement({
        id: "s2",
        distributor: { id: "d2", full_name: "=HYPERLINK(1)", phone: "2" },
      }),
    ]);

    expect(csv.text).toContain('"Ama ""A"", Mensah",1,120.00');
    expect(csv.text).toContain("'=HYPERLINK(1),2,120.00");
  });
});

describe("payoutTotals", () => {
  it("adds what is left to pay, what was paid and what is held back", () => {
    expect(
      payoutTotals([
        statement({ pending_pesewas: 500 }),
        statement({ id: "s2", status: "paid", verified_pesewas: 3000 }),
      ]),
    ).toEqual({ toPay: 12000, paid: 3000, heldBack: 500 });
  });
});

describe("statementStatus", () => {
  it("says paid, unpaid, or nothing to pay", () => {
    expect(statementStatus(statement({ status: "paid" })).label).toBe("Paid");
    expect(statementStatus(statement()).label).toBe("Unpaid");
    expect(statementStatus(statement({ verified_pesewas: 0 })).label).toBe(
      "Nothing to pay",
    );
  });
});

describe("readPayment (A-51)", () => {
  const today = "2026-12-05";

  it("accepts a past date and a trimmed reference", () => {
    expect(readPayment("2026-12-01", "  MM123  ", today)).toEqual({
      errors: {},
      body: { paid_on: "2026-12-01", payment_reference: "MM123" },
    });
  });

  it("needs a date that is not in the future", () => {
    expect(readPayment("", "MM1", today).errors.paidOn).toBeTruthy();
    expect(readPayment("2026-12-06", "MM1", today).errors.paidOn).toBeTruthy();
  });

  it("needs a reference of a sensible length", () => {
    expect(readPayment(today, "   ", today).errors.reference).toBeTruthy();
    expect(
      readPayment(today, "x".repeat(REFERENCE_MAX_LENGTH + 1), today).errors
        .reference,
    ).toBeTruthy();
  });
});

describe("payoutMonths", () => {
  it("offers finished months only, newest first, across the new year", () => {
    expect(payoutMonths(new Date("2027-01-15T12:00:00Z"), 3)).toEqual([
      "2026-12",
      "2026-11",
      "2026-10",
    ]);
  });
});

describe("formatMonth", () => {
  it("names the month in full", () => {
    expect(formatMonth("2026-11")).toBe("November 2026");
  });
});
