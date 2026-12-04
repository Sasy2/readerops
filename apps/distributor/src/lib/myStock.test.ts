import { describe, expect, it } from "vitest";
import { lowStock, totalPairs, type HeldStock } from "./myStock";

const stock: HeldStock[] = [
  { lens_power: 1.5, quantity: 4, low_stock_threshold: 5, low_stock: true },
  { lens_power: 2, quantity: 12, low_stock_threshold: 5, low_stock: false },
  { lens_power: 2.5, quantity: 0, low_stock_threshold: 3, low_stock: true },
  { lens_power: 3, quantity: 0, low_stock_threshold: null, low_stock: false },
];

describe("totalPairs (#108, D-22)", () => {
  it("adds every power", () => {
    expect(totalPairs(stock)).toBe(16);
    expect(totalPairs([])).toBe(0);
  });
});

describe("lowStock (D-25)", () => {
  it("keeps the server's low powers, fewest pairs first", () => {
    expect(lowStock(stock).map((line) => line.lens_power)).toEqual([2.5, 1.5]);
  });
});
