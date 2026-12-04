import { describe, expect, it } from "vitest";
import {
  creditStatus,
  describeEntry,
  readRepayment,
  type CreditEntry,
} from "./credit";

const entry: CreditEntry = {
  id: 1,
  type: "charge",
  amount_pesewas: 25000,
  quantity: 10,
  unit_cost_pesewas: 2500,
  allocation_id: 3,
  due_on: "2027-01-10",
  paid_on: null,
  note: null,
  created_at: "2026-12-04T15:00:00Z",
};

describe("creditStatus (#98, A-65)", () => {
  it("shows overdue, owing or paid up", () => {
    const base = {
      balance_pesewas: 100,
      next_due_on: "2027-01-10",
      overdue: false,
    };
    expect(creditStatus({ ...base, overdue: true }).label).toBe("Overdue");
    expect(creditStatus(base).label).toBe("Owing");
    expect(
      creditStatus({ ...base, balance_pesewas: 0, next_due_on: null }).label,
    ).toBe("Paid up");
  });
});

describe("describeEntry (A-67)", () => {
  it("says what each entry was", () => {
    expect(describeEntry(entry)).toEqual({
      title: "Stock received",
      detail: "10 pairs at GH₵ 25.00 each, due 10 Jan 2027",
    });
    expect(
      describeEntry({
        ...entry,
        type: "repayment",
        quantity: null,
        unit_cost_pesewas: null,
        paid_on: "2026-12-03",
        note: "Receipt 12",
      }),
    ).toEqual({ title: "Repayment", detail: "Paid 3 Dec 2026. Receipt 12" });
    expect(
      describeEntry({ ...entry, type: "return_credit", quantity: 1 }).detail,
    ).toBe("1 pair at GH₵ 25.00 each");
  });
});

describe("readRepayment (A-62, A-63)", () => {
  it("sends pesewas and a trimmed note", () => {
    expect(
      readRepayment("50", "2026-12-03", " Receipt 12 ", 17500, "2026-12-04")
        .body,
    ).toEqual({
      amount_pesewas: 5000,
      paid_on: "2026-12-03",
      note: "Receipt 12",
    });
  });

  it("refuses more than they owe, nothing, and a future day", () => {
    const { errors, body } = readRepayment(
      "200",
      "2026-12-05",
      "",
      17500,
      "2026-12-04",
    );
    expect(body).toBeUndefined();
    expect(errors).toEqual({
      amount: "This is more than they owe (GH₵ 175.00)",
      paidOn: "Choose today or an earlier day",
    });
    expect(
      readRepayment("0", "2026-12-04", "", 100, "2026-12-04").errors.amount,
    ).toBe("Enter at least GH₵ 0.01");
  });
});
