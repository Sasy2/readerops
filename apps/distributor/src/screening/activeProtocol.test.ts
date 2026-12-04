import { describe, expect, it } from "vitest";
import { toProtocol, type ServerProtocol } from "./activeProtocol";
import { DEFAULT_PROTOCOL } from "./protocol";

/** The server's v1.0.0 as GET /api/protocol/active returns it (ProtocolVersionSeeder). */
const seeded: ServerProtocol = {
  version: "1.0.0",
  min_age: 35,
  age_to_power: DEFAULT_PROTOCOL.ageToPower,
  red_flags: DEFAULT_PROTOCOL.redFlags,
  min_screening_ms: 20000,
  ladder: DEFAULT_PROTOCOL.ladder.map((level) => ({
    n: level.n,
    logmar: level.logMAR,
  })),
  symbols_per_level: 5,
  pass_mark: 3,
  impairment_logmar: 0.27,
  near_distance_mm: 400,
  test_field_margin_deg: 0.5,
  start_level_index: 4,
  min_stroke_px: 3,
  distance_check_mm: 3000,
  distance_check_logmar: 0.18,
  power_min: 1,
  power_max: 3,
  fit_check_level_index: 8,
  min_answer_ms: 300,
  plausible_px_per_mm_min: 2,
  plausible_px_per_mm_max: 25,
  practice_level_index: 0,
  practice_symbols: 3,
  practice_pass_mark: 2,
};

describe("toProtocol (#106, A-13)", () => {
  it("maps the server's v1.0.0 to the phone's built-in v1.0.0", () => {
    expect(toProtocol(seeded)).toEqual(DEFAULT_PROTOCOL);
  });

  it("takes every number from the server", () => {
    const protocol = toProtocol({ ...seeded, version: "1.1.0", pass_mark: 4 });
    expect(protocol.version).toBe("1.1.0");
    expect(protocol.passMark).toBe(4);
  });
});
