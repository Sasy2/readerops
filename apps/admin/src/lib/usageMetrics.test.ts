import { describe, expect, it } from "vitest";
import {
  addDays,
  chartTop,
  formatPerDay,
  formatRate,
  plural,
  metricsCsv,
  metricsPath,
} from "./usageMetrics";

const day = (screenings: number) => ({
  date: "2026-12-01",
  screenings,
  distributors: 1,
});

describe("metricsPath (#113, #114)", () => {
  it("asks for the days ending today, today included", () => {
    expect(metricsPath("usage", 7, "2026-12-05", "")).toBe(
      "/api/admin/metrics/usage?from=2026-11-29&to=2026-12-05",
    );
  });

  it("adds the region only when one is chosen", () => {
    expect(metricsPath("dprize", 30, "2026-12-05", "3")).toBe(
      "/api/admin/metrics/dprize?from=2026-11-06&to=2026-12-05&region_id=3",
    );
  });
});

describe("metricsCsv (#116, A-35)", () => {
  it("asks for the shown view as CSV and names it as the server does", () => {
    expect(metricsCsv("dprize", 7, "2026-12-05", "3")).toEqual({
      path: "/api/admin/metrics/dprize?from=2026-11-29&to=2026-12-05&region_id=3&format=csv",
      filename: "dprize-metrics-2026-11-29-to-2026-12-05.csv",
    });
    expect(metricsCsv("usage", 30, "2026-12-05", "").filename).toBe(
      "usage-metrics-2026-11-06-to-2026-12-05.csv",
    );
  });
});

describe("addDays", () => {
  it("crosses months and years", () => {
    expect(addDays("2027-01-02", -89)).toBe("2026-10-05");
    expect(addDays("2026-02-28", 1)).toBe("2026-03-01");
  });
});

describe("formatting", () => {
  it("shows rates as percentages and a dash for none", () => {
    expect(formatRate(0.13)).toBe("13%");
    expect(formatRate(null)).toBe("–");
  });

  it("shows screenings per day with one decimal", () => {
    expect(formatPerDay(3.25)).toBe("3.3");
    expect(formatPerDay(null)).toBe("–");
  });

  it("counts with the right word", () => {
    expect(plural(1, "screening")).toBe("1 screening");
    expect(plural(1200, "screening")).toBe("1,200 screenings");
  });
});

describe("chartTop", () => {
  it("rounds the busiest day up to an even round number", () => {
    expect(chartTop([day(8), day(3)])).toBe(10);
    expect(chartTop([day(13)])).toBe(20);
    expect(chartTop([day(37)])).toBe(50);
    expect(chartTop([day(0)])).toBe(10);
  });
});
