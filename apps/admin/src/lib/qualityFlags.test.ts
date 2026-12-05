import { describe, expect, it } from "vitest";
import {
  NO_FILTERS,
  ageOn,
  dateRangeError,
  describeFlag,
  flagLabel,
  formatDuration,
  qualityFlagsPath,
  stepTimeline,
  type QualityFlag,
} from "./qualityFlags";

const flag = (
  type: string,
  detail: Record<string, unknown> | null,
): QualityFlag => ({
  id: 1,
  type,
  detail,
  screening_id: null,
  created_at: "2026-12-05T10:00:00Z",
});

describe("describeFlag (#115, A-44)", () => {
  it("says what the server saw in plain words", () => {
    expect(
      describeFlag(
        flag("too_fast", { duration_ms: 15000, min_screening_ms: 20000 }),
      ),
    ).toEqual(["Took 15 s; the minimum is 20 s"]);
    expect(
      describeFlag(
        flag("shared_device", { other_distributor_ids: ["a", "b"] }),
      ),
    ).toEqual(["The same phone also screened for 2 other distributors"]);
    expect(
      describeFlag(
        flag("high_abandon_rate", {
          screenings: 20,
          incomplete: 9,
          rate: 0.45,
          max_rate: 0.3,
          days: 7,
        }),
      ),
    ).toEqual([
      "9 of 20 screenings unfinished in 7 days (45%; the limit is 30%)",
    ]);
  });

  it("describes both halves of a power mismatch", () => {
    expect(
      describeFlag(
        flag("power_mismatch", {
          recommended_power: 2,
          age_table_power: 1.5,
          chosen_power: 2.5,
          fit_power: 2,
        }),
      ),
    ).toEqual([
      "Started at +2.00, the age table says +1.50; chose +2.50, the fit confirmed +2.00",
    ]);
  });

  it("falls back to name and value for anything it doesn't know", () => {
    expect(
      describeFlag(flag("new_check", { tries: 3, steps: ["a", "b"] })),
    ).toEqual(["Tries: 3", "Steps: a, b"]);
    expect(flagLabel("new_check")).toBe("New check");
  });
});

describe("qualityFlagsPath", () => {
  it("leaves out empty filters", () => {
    expect(qualityFlagsPath(NO_FILTERS, 1)).toBe(
      "/api/admin/quality-flags?page=1",
    );
    expect(
      qualityFlagsPath(
        { type: "too_fast", distributorId: "d1", from: "2026-12-01", to: "" },
        2,
      ),
    ).toBe(
      "/api/admin/quality-flags?page=2&type=too_fast&distributor_id=d1&from=2026-12-01",
    );
  });

  it("refuses an end date before the start", () => {
    expect(
      dateRangeError({ ...NO_FILTERS, from: "2026-12-05", to: "2026-12-01" }),
    ).toBeTruthy();
    expect(
      dateRangeError({ ...NO_FILTERS, from: "2026-12-01", to: "2026-12-01" }),
    ).toBeUndefined();
  });
});

describe("stepTimeline (A-36)", () => {
  it("orders steps by time and measures each until the next or the end", () => {
    expect(
      stepTimeline(
        {
          near: "2026-12-05T10:01:00Z",
          consent: "2026-12-05T10:00:00Z",
          result: "2026-12-05T10:03:30Z",
        },
        "2026-12-05T10:04:00Z",
      ),
    ).toEqual([
      { step: "consent", startedAt: "2026-12-05T10:00:00Z", durationMs: 60000 },
      { step: "near", startedAt: "2026-12-05T10:01:00Z", durationMs: 150000 },
      { step: "result", startedAt: "2026-12-05T10:03:30Z", durationMs: 30000 },
    ]);
  });

  it("leaves the last step open when the screening has no end", () => {
    expect(
      stepTimeline({ consent: "2026-12-05T10:00:00Z" }, null)[0].durationMs,
    ).toBeNull();
    expect(stepTimeline(null, null)).toEqual([]);
  });
});

describe("formatDuration and ageOn", () => {
  it("reads durations simply", () => {
    expect(formatDuration(15000)).toBe("15 s");
    expect(formatDuration(125000)).toBe("2 min 5 s");
    expect(formatDuration(3780000)).toBe("1 h 3 min");
  });

  it("counts whole years, a day before the birthday included", () => {
    expect(ageOn("1970-12-06", "2026-12-05T10:00:00Z")).toBe(55);
    expect(ageOn("1970-12-05", "2026-12-05T10:00:00Z")).toBe(56);
  });
});
