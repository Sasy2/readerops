import { describe, expect, it } from "vitest";
import { outcomeRows, partOf, type DPrizeMetrics } from "./dprizeMetrics";

const screenings = (
  people_by_outcome: Partial<DPrizeMetrics["screenings"]["people_by_outcome"]>,
): DPrizeMetrics["screenings"] => {
  const counts = {
    buy: 0,
    refer: 0,
    blocked: 0,
    no_correction_needed: 0,
    incomplete: 0,
    not_scored: 0,
    ...people_by_outcome,
  };
  const people = Object.values(counts).reduce((sum, n) => sum + n, 0);
  return { total: people, people, people_by_outcome: counts };
};

describe("outcomeRows (#114, A-34)", () => {
  it("lists outcomes in report order with each one's share of people", () => {
    const rows = outcomeRows(screenings({ buy: 3, refer: 1 }));

    expect(rows.map((row) => row.key)).toEqual([
      "buy",
      "refer",
      "no_correction_needed",
      "blocked",
      "incomplete",
    ]);
    expect(rows[0]).toMatchObject({ people: 3, share: 0.75 });
    expect(rows[1]).toMatchObject({ people: 1, share: 0.25 });
  });

  it("shows not scored only when someone has it", () => {
    const rows = outcomeRows(screenings({ buy: 1, not_scored: 1 }));
    expect(rows.at(-1)).toMatchObject({ key: "not_scored", share: 0.5 });
  });

  it("gives every share as 0 when no one was screened", () => {
    expect(outcomeRows(screenings({})).every((row) => row.share === 0)).toBe(
      true,
    );
  });
});

describe("partOf", () => {
  it("reads as a part of a whole", () => {
    expect(partOf(12, 1031)).toBe("12 of 1,031");
  });
});
