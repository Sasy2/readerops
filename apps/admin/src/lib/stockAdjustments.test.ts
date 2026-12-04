import { describe, expect, it } from "vitest";
import {
  STORE,
  adjustmentRequest,
  hasAdjustmentErrors,
  serverAdjustmentErrors,
  validateAdjustment,
  type AdjustmentForm,
} from "./stockAdjustments";

const form: AdjustmentForm = {
  source: "e6253f9f-0cab-46f7-bf66-616d8f21809e",
  lines: [{ power: "2", quantity: "3" }],
  text: " Moving away ",
};

describe("validateAdjustment (#97)", () => {
  it("accepts a return with an optional note (A-26)", () => {
    expect(
      hasAdjustmentErrors(validateAdjustment("return", { ...form, text: "" })),
    ).toBe(false);
  });

  it("needs a reason for a write-off (A-27)", () => {
    expect(validateAdjustment("write-off", { ...form, text: " " }).note).toBe(
      "Say why this stock is written off",
    );
  });

  it("needs a source", () => {
    expect(validateAdjustment("return", { ...form, source: "" }).source).toBe(
      "Choose who is returning stock",
    );
    expect(
      validateAdjustment("write-off", { ...form, source: "" }).source,
    ).toBe("Choose where the stock was");
  });
});

describe("adjustmentRequest", () => {
  it("builds a return for a distributor", () => {
    expect(adjustmentRequest("return", form)).toEqual({
      path: "/api/admin/stock/returns",
      body: {
        distributor_id: form.source,
        items: [{ lens_power: 2, quantity: 3 }],
        note: "Moving away",
      },
    });
  });

  it("leaves the distributor out for the store's write-off", () => {
    expect(
      adjustmentRequest("write-off", {
        ...form,
        source: STORE,
        text: "Broken",
      }),
    ).toEqual({
      path: "/api/admin/stock/write-offs",
      body: { items: [{ lens_power: 2, quantity: 3 }], reason: "Broken" },
    });
  });
});

describe("serverAdjustmentErrors", () => {
  it("puts the held-pairs message on its line and the reason on the text", () => {
    const errors = serverAdjustmentErrors(
      {
        "items.0.quantity": [
          "The distributor holds only 0 pairs of this power.",
        ],
        reason: ["Say why this stock is written off."],
      },
      1,
    );
    expect(errors.lines[0].quantity).toBe(
      "The distributor holds only 0 pairs of this power.",
    );
    expect(errors.note).toBe("Say why this stock is written off.");
  });
});
