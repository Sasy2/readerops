import { describe, expect, it } from "vitest";
import { formatLensPower, stockedLensPowers } from "./lensPower";

describe("stockedLensPowers (A-78)", () => {
  it("lists every quarter-dioptre power from +1.00 to +3.00", () => {
    const powers = stockedLensPowers();
    expect(powers).toHaveLength(9);
    expect(powers[0]).toBe(1);
    expect(powers[5]).toBe(2.25);
    expect(powers.at(-1)).toBe(3);
  });
});

describe("formatLensPower", () => {
  it("shows a plus sign and two decimals", () => {
    expect(formatLensPower(2)).toBe("+2.00");
    expect(formatLensPower(1.25)).toBe("+1.25");
  });
});
