import { describe, expect, it } from "vitest";
import { formatMonth, sampleStatements } from "./statements";

describe("formatMonth (#120)", () => {
  it("names the month in full", () => {
    expect(formatMonth("2026-11")).toBe("November 2026");
    expect(formatMonth("2027-01")).toBe("January 2027");
  });

  it("leaves anything else as it is", () => {
    expect(formatMonth("soon")).toBe("soon");
  });
});

describe("sampleStatements", () => {
  it("adds up: each total is the sum of its lines", () => {
    for (const statement of sampleStatements()) {
      const sum = statement.lines.reduce(
        (total, line) => total + line.commission_pesewas,
        0,
      );
      expect(statement.commission_pesewas).toBe(sum);
    }
  });
});
