import { describe, expect, it } from "vitest";
import {
  readPriceForm,
  serverPriceErrors,
  toPriceForm,
  type PriceSettings,
} from "./priceSettings";

const settings: PriceSettings = {
  retail_price_pesewas: 5000,
  sale_commission_pesewas: 1000,
  second_pair_commission_pesewas: 500,
  unit_cost_pesewas: null,
  updated_at: null,
};

describe("toPriceForm (#100)", () => {
  it("shows cedis, and leaves unset values empty", () => {
    expect(toPriceForm(settings)).toEqual({
      retail_price_pesewas: "50.00",
      sale_commission_pesewas: "10.00",
      second_pair_commission_pesewas: "5.00",
      unit_cost_pesewas: "",
    });
  });
});

describe("readPriceForm (A-15 to A-17)", () => {
  it("sends every amount as whole pesewas", () => {
    expect(
      readPriceForm({
        retail_price_pesewas: "50",
        sale_commission_pesewas: "10.5",
        second_pair_commission_pesewas: "0",
        unit_cost_pesewas: "25.00",
      }).body,
    ).toEqual({
      retail_price_pesewas: 5000,
      sale_commission_pesewas: 1050,
      second_pair_commission_pesewas: 0,
      unit_cost_pesewas: 2500,
    });
  });

  it("needs all four values", () => {
    const result = readPriceForm(toPriceForm(settings));
    expect(result.body).toBeUndefined();
    expect(result.errors).toEqual({
      unit_cost_pesewas: "Enter an amount in cedis",
    });
  });
});

describe("serverPriceErrors", () => {
  it("puts the server's messages on the fields", () => {
    expect(
      serverPriceErrors({ unit_cost_pesewas: ["Must be at least 0."] })
        .unit_cost_pesewas,
    ).toBe("Must be at least 0.");
  });
});
