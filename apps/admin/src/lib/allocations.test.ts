import { describe, expect, it } from "vitest";
import {
  allocationBody,
  allocationStatus,
  hasAllocationErrors,
  serverAllocationErrors,
  todayIso,
  validateAllocation,
  type Allocation,
  type AllocationForm,
} from "./allocations";

const form: AllocationForm = {
  distributorId: "e6253f9f-0cab-46f7-bf66-616d8f21809e",
  lines: [{ power: "2.25", quantity: "10" }],
  dueOn: "2027-01-04",
  note: " Answers request 7 ",
};

describe("validateAllocation (#96, A-19, A-61)", () => {
  it("accepts a complete allocation", () => {
    expect(hasAllocationErrors(validateAllocation(form, "2026-12-04"))).toBe(
      false,
    );
  });

  it("needs a distributor, a due date and valid lines", () => {
    const errors = validateAllocation(
      {
        distributorId: "",
        lines: [{ power: "", quantity: "0" }],
        dueOn: "",
        note: "",
      },
      "2026-12-04",
    );
    expect(errors.distributorId).toBe("Choose a distributor");
    expect(errors.dueOn).toBe("Choose the day they must pay by");
    expect(errors.lines[0]).toEqual({
      power: "Choose a lens power",
      quantity: "Enter at least 1",
    });
  });

  it("refuses a due date in the past, allows today", () => {
    expect(
      validateAllocation({ ...form, dueOn: "2026-12-03" }, "2026-12-04").dueOn,
    ).toBe("Choose today or a later day");
    expect(
      validateAllocation({ ...form, dueOn: "2026-12-04" }, "2026-12-04").dueOn,
    ).toBeUndefined();
  });
});

describe("allocationBody", () => {
  it("sends numbers and a trimmed note", () => {
    expect(allocationBody(form)).toEqual({
      distributor_id: form.distributorId,
      lines: [{ lens_power: 2.25, quantity: 10 }],
      repayment_due_on: "2027-01-04",
      note: "Answers request 7",
    });
  });
});

describe("serverAllocationErrors", () => {
  it("puts the free-stock message on its line", () => {
    const errors = serverAllocationErrors(
      {
        "lines.1.quantity": [
          "Only 5 pairs of this power are free in the store.",
        ],
      },
      2,
    );
    expect(errors.lines[1].quantity).toBe(
      "Only 5 pairs of this power are free in the store.",
    );
    expect(errors.lines[0].quantity).toBeUndefined();
  });
});

describe("allocationStatus (A-20)", () => {
  it("is not confirmed until the distributor confirms", () => {
    const pending = { status: "pending" } as Allocation;
    expect(allocationStatus(pending).label).toBe("Not confirmed");
    expect(allocationStatus({ ...pending, status: "confirmed" }).label).toBe(
      "Confirmed",
    );
  });
});

describe("todayIso", () => {
  it("formats as YYYY-MM-DD", () => {
    expect(todayIso()).toMatch(/^\d{4}-\d{2}-\d{2}$/);
  });
});
