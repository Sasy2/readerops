import { describe, expect, it } from "vitest";
import {
  hasProtocolErrors,
  nextVersion,
  serverProtocolErrors,
  toBody,
  toForm,
  validateForm,
  validatePublish,
  versionStatus,
  type ProtocolVersion,
} from "./protocol";

const version = {
  id: 2,
  version: "1.0.0",
  status: "draft",
  is_active: false,
  min_age: 35,
  age_to_power: [{ from: 35, to: 45, power: 1 }],
  red_flags: ["Do you have diabetes?"],
  min_screening_ms: 20000,
  ladder: [
    { n: "N64", logmar: 1.3 },
    { n: "N3.2", logmar: 0 },
  ],
  symbols_per_level: 5,
  pass_mark: 3,
  impairment_logmar: 0.27,
  near_distance_mm: 400,
  test_field_margin_deg: 0.5,
  start_level_index: 0,
  min_stroke_px: 3,
  distance_check_mm: 3000,
  distance_check_logmar: 0.18,
  power_min: 1,
  power_max: 3,
  fit_check_level_index: 1,
  min_answer_ms: 300,
  plausible_px_per_mm_min: 2,
  plausible_px_per_mm_max: 25,
  practice_level_index: 0,
  practice_symbols: 3,
  practice_pass_mark: 2,
  reviewer_name: null,
  reviewed_on: null,
  published_at: null,
  created_at: "2026-12-03T09:00:00Z",
  updated_at: "2026-12-03T09:00:00Z",
} satisfies ProtocolVersion;

describe("toForm and toBody (#99)", () => {
  it("round-trips a version into the same body", () => {
    const meta = new Set([
      "id",
      "status",
      "is_active",
      "reviewer_name",
      "reviewed_on",
      "published_at",
      "created_at",
      "updated_at",
    ]);
    const body = Object.fromEntries(
      Object.entries(version).filter(([key]) => !meta.has(key)),
    );
    expect(toBody(toForm(version))).toEqual(body);
  });

  it("shows lens powers with two decimals", () => {
    expect(toForm(version).ageToPower[0].power).toBe("1.00");
  });
});

describe("validateForm", () => {
  it("accepts a complete version", () => {
    expect(hasProtocolErrors(validateForm(toForm(version)))).toBe(false);
  });

  it("flags empty and non-number values on their API paths", () => {
    const form = toForm(version);
    form.scalars.min_age = "";
    form.scalars.impairment_logmar = "abc";
    form.ladder[1].logmar = "";
    form.redFlags[0] = " ";
    form.version = "1.1";
    expect(validateForm(form)).toEqual({
      version: "Use three numbers, like 1.1.0",
      min_age: "Enter a number",
      impairment_logmar: "Use a number, like 0.3",
      "ladder.1.logmar": "Enter a number",
      "red_flags.0": "Write the question",
    });
  });

  it("asks for a level when an index is missing", () => {
    const form = toForm(version);
    form.scalars.start_level_index = "";
    expect(validateForm(form).start_level_index).toBe("Choose a level");
  });
});

describe("serverProtocolErrors", () => {
  it("keeps the first message per path", () => {
    expect(
      serverProtocolErrors({
        "ladder.1.logmar": [
          "Each level must be smaller (lower logMAR) than the one before.",
          "x",
        ],
      }),
    ).toEqual({
      "ladder.1.logmar":
        "Each level must be smaller (lower logMAR) than the one before.",
    });
  });
});

describe("nextVersion", () => {
  it("steps the highest minor version", () => {
    expect(nextVersion(["1.0.0", "1.2.0", "0.9.5"])).toBe("1.3.0");
    expect(nextVersion([])).toBe("1.0.0");
  });
});

describe("versionStatus (A-13, A-14)", () => {
  it("marks the active, replaced and draft versions", () => {
    expect(
      versionStatus({ ...version, status: "published", is_active: true }).label,
    ).toBe("Active");
    expect(versionStatus({ ...version, status: "published" }).label).toBe(
      "Replaced",
    );
    expect(versionStatus(version).label).toBe("Draft");
  });
});

describe("validatePublish (A-68)", () => {
  it("blocks publishing without a reviewer and a past or present review date", () => {
    expect(validatePublish(" ", "", "2026-12-04")).toEqual({
      reviewerName: "Enter who reviewed this version",
      reviewedOn: "Choose the day they reviewed it",
    });
    expect(
      validatePublish("Ama Mensah", "2026-12-05", "2026-12-04").reviewedOn,
    ).toBe("Choose today or an earlier day");
    expect(validatePublish("Ama Mensah", "2026-12-04", "2026-12-04")).toEqual(
      {},
    );
  });
});
