import { describe, expect, it } from "vitest";
import {
  EMPTY_REQUEST,
  serverStockRequestErrors,
  stockRequestBody,
  validateStockRequest,
} from "./stockRequest";

describe("validateStockRequest (#108, D-24)", () => {
  it("accepts a power and 1 to 1000 pairs", () => {
    expect(
      validateStockRequest({ power: "2.25", quantity: "10", note: "" }),
    ).toEqual({});
  });

  it("says what is missing", () => {
    expect(validateStockRequest(EMPTY_REQUEST)).toEqual({
      power: "Choose a lens power",
      quantity: "Enter the number of pairs",
    });
  });

  it("matches the server's limit of 1000 pairs", () => {
    expect(
      validateStockRequest({ power: "2", quantity: "1001", note: "" }).quantity,
    ).toBe("Enter 1,000 or fewer");
  });
});

describe("stockRequestBody", () => {
  it("sends numbers and a trimmed note, or null", () => {
    expect(
      stockRequestBody({ power: "2.25", quantity: "10", note: " Market day " }),
    ).toEqual({
      lens_power: 2.25,
      quantity: 10,
      note: "Market day",
    });
    expect(
      stockRequestBody({ power: "2", quantity: "1", note: " " }).note,
    ).toBeNull();
  });
});

describe("serverStockRequestErrors", () => {
  it("puts the server's messages on the fields", () => {
    expect(
      serverStockRequestErrors({ lens_power: ["Not a stocked power."] }).power,
    ).toBe("Not a stocked power.");
  });
});
