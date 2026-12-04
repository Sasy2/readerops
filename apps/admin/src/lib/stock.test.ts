import { describe, expect, it } from "vitest";
import {
  hasReceiptErrors,
  parseThreshold,
  receiptBody,
  serverReceiptErrors,
  validateReceipt,
  withEveryPower,
} from "./stock";

describe("validateReceipt (#95, A-18)", () => {
  it("accepts lines with a power and a quantity each", () => {
    const errors = validateReceipt(
      [
        { power: "1.5", quantity: "20" },
        { power: "2", quantity: "5" },
      ],
      "Delivery 14",
    );
    expect(hasReceiptErrors(errors)).toBe(false);
  });

  it("asks for a power and a quantity on an empty line", () => {
    expect(validateReceipt([{ power: "", quantity: "" }], "").lines[0]).toEqual(
      { power: "Choose a lens power", quantity: "Enter the number of pairs" },
    );
  });

  it("refuses the same power twice, as the server does", () => {
    const errors = validateReceipt(
      [
        { power: "2", quantity: "5" },
        { power: "2", quantity: "3" },
      ],
      "",
    );
    expect(errors.lines[1].power).toBe("This power is already listed");
  });

  it("refuses more than the server's cap", () => {
    expect(
      validateReceipt([{ power: "2", quantity: "100001" }], "").lines[0]
        .quantity,
    ).toBe("Enter 100,000 or fewer");
  });
});

describe("receiptBody", () => {
  it("sends numbers, and no note when it is blank", () => {
    expect(receiptBody([{ power: "2.25", quantity: "12" }], "  ")).toEqual({
      items: [{ lens_power: 2.25, quantity: 12 }],
      note: null,
    });
  });
});

describe("serverReceiptErrors", () => {
  it("puts item errors on their line", () => {
    const errors = serverReceiptErrors(
      { "items.1.lens_power": ["Not a stocked power."] },
      2,
    );
    expect(errors.lines[1].power).toBe("Not a stocked power.");
    expect(errors.lines[0]).toEqual({ power: undefined, quantity: undefined });
  });
});

describe("parseThreshold (A-24)", () => {
  it("treats an empty field as no alert", () => {
    expect(parseThreshold(" ")).toEqual({ value: null });
  });

  it("allows zero and whole numbers", () => {
    expect(parseThreshold("0")).toEqual({ value: 0 });
    expect(parseThreshold("5")).toEqual({ value: 5 });
  });

  it("refuses fractions", () => {
    expect(parseThreshold("2.5")).toEqual({
      error: "Use a whole number, like 20",
    });
  });
});

describe("withEveryPower (A-23)", () => {
  it("adds the stocked powers the server has no row for, lowest first", () => {
    const rows = withEveryPower([
      {
        lens_power: 2,
        store: 40,
        distributors: 10,
        total: 50,
        low_stock_threshold: 5,
      },
    ]);
    expect(rows).toHaveLength(9);
    expect(rows[0]).toMatchObject({ lens_power: 1, total: 0 });
    expect(rows[4]).toMatchObject({ lens_power: 2, total: 50 });
  });
});
