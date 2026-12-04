import { describe, expect, it } from "vitest";
import {
  serverStockRequestErrors,
  stockRequestBody,
  validateStockRequest,
} from "./stockRequest";

describe("validateStockRequest (#108, D-24)", () => {
  it("accepts a power and a number of pairs", () => {
    expect(validateStockRequest("2", "10", "")).toEqual({});
  });

  it("asks for a power and pairs", () => {
    expect(validateStockRequest("", "", "")).toEqual({
      power: "Choose a lens power",
      quantity: "Enter the number of pairs",
    });
  });

  it("matches the server's cap of 1,000 pairs", () => {
    expect(validateStockRequest("2", "1001", "").quantity).toBe(
      "Enter 1,000 or fewer",
    );
  });
});

describe("stockRequestBody", () => {
  it("sends numbers, and no note when it is blank", () => {
    expect(stockRequestBody("2.25", "6", " ")).toEqual({
      lens_power: 2.25,
      quantity: 6,
      note: null,
    });
  });
});

describe("serverStockRequestErrors", () => {
  it("puts the server's messages on the fields", () => {
    expect(
      serverStockRequestErrors({ lens_power: ["Not a stocked power."] }),
    ).toEqual({
      power: "Not a stocked power.",
      quantity: undefined,
      note: undefined,
    });
  });
});
