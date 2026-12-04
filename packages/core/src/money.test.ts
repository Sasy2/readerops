import { describe, expect, it } from "vitest";
import { formatPesewas, parseCedis, pesewasToCedisText } from "./money";

describe("formatPesewas", () => {
  it("shows cedis with two decimals and a sign for credits", () => {
    expect(formatPesewas(5000)).toBe("GH₵ 50.00");
    expect(formatPesewas(123456)).toBe("GH₵ 1,234.56");
    expect(formatPesewas(-500)).toBe("-GH₵ 5.00");
  });
});

describe("pesewasToCedisText", () => {
  it("gives a field's starting text", () => {
    expect(pesewasToCedisText(2550)).toBe("25.50");
  });
});

describe("parseCedis", () => {
  it("reads whole and decimal cedis exactly", () => {
    expect(parseCedis("50")).toEqual({ pesewas: 5000 });
    expect(parseCedis(" 50.5 ")).toEqual({ pesewas: 5050 });
    expect(parseCedis("0.29")).toEqual({ pesewas: 29 });
    expect(parseCedis("1,250.00")).toEqual({ pesewas: 125000 });
  });

  it("refuses empty, negative and over-precise amounts", () => {
    expect(parseCedis("")).toEqual({ error: "Enter an amount in cedis" });
    expect(parseCedis("-5")).toEqual({
      error: "Use cedis and pesewas, like 50.00",
    });
    expect(parseCedis("1.234")).toEqual({
      error: "Use cedis and pesewas, like 50.00",
    });
  });

  it("can require a minimum", () => {
    expect(parseCedis("0", { min: 1 })).toEqual({
      error: "Enter at least GH₵ 0.01",
    });
  });
});
