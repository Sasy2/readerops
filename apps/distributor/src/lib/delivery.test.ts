import { describe, expect, it } from "vitest";
import type { Allocation } from "@readerops/core/allocation";
import {
  deliveryBody,
  deliveryForm,
  hasDeliveryErrors,
  serverDeliveryErrors,
  shortfall,
  validateDelivery,
} from "./delivery";

const allocation: Allocation = {
  id: 3,
  distributor: { id: "d-1", full_name: "Kofi Asante" },
  status: "pending",
  lines: [
    { lens_power: 1.5, quantity: 20, received_quantity: null },
    { lens_power: 2.25, quantity: 10, received_quantity: null },
  ],
  total_quantity: 30,
  repayment_due_on: "2027-01-04",
  note: null,
  mismatch: false,
  confirmed_at: null,
  created_at: "2026-12-04T14:00:00.000000Z",
};

describe("deliveryForm (#108, D-23)", () => {
  it("starts every line at the pairs sent", () => {
    expect(deliveryForm(allocation)).toEqual(["20", "10"]);
  });
});

describe("validateDelivery", () => {
  it("accepts 0 up to the pairs sent", () => {
    const errors = validateDelivery(allocation, ["0", "10"]);
    expect(hasDeliveryErrors(errors)).toBe(false);
  });

  it("refuses more than was sent, an empty line and a non-number", () => {
    expect(validateDelivery(allocation, ["21", ""]).lines).toEqual([
      "Enter 20 or fewer",
      "Enter the number of pairs",
    ]);
    expect(validateDelivery(allocation, ["1.5", "10"]).lines[0]).toBe(
      "Use a whole number, like 20",
    );
  });
});

describe("shortfall (A-41)", () => {
  it("is the pairs missing, never negative", () => {
    expect(shortfall(20, "18")).toBe(2);
    expect(shortfall(20, "20")).toBe(0);
    expect(shortfall(20, "")).toBe(0);
  });
});

describe("deliveryBody", () => {
  it("sends one line for every lens power, as numbers", () => {
    expect(deliveryBody(allocation, ["18", " 10 "])).toEqual({
      lines: [
        { lens_power: 1.5, received_quantity: 18 },
        { lens_power: 2.25, received_quantity: 10 },
      ],
    });
  });
});

describe("serverDeliveryErrors", () => {
  it("puts line errors on their line", () => {
    const errors = serverDeliveryErrors(allocation, {
      "lines.1.received_quantity": [
        "The store holds only 4 pairs of this power.",
      ],
    });
    expect(errors.lines).toEqual([
      undefined,
      "The store holds only 4 pairs of this power.",
    ]);
    expect(errors.form).toBeUndefined();
  });

  it("explains a missing unit cost in plain words", () => {
    const errors = serverDeliveryErrors(allocation, {
      unit_cost_pesewas: ["No unit cost is set yet."],
    });
    expect(errors.form).toMatch(/price of a pair/);
    expect(hasDeliveryErrors(errors)).toBe(true);
  });
});
