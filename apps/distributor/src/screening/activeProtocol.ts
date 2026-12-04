/**
 * The protocol a screening runs under (#106, A-13): the server's active version, saved on the
 * phone so screening keeps working offline. Shape: docs/api.md > GET /api/protocol/active.
 */
import { apiRequest } from "@readerops/core/api";
import {
  DEFAULT_PROTOCOL,
  type AgePower,
  type LadderLevel,
  type Protocol,
} from "./protocol";

/** ProtocolVersionResource, the fields the screening uses. */
export type ServerProtocol = {
  version: string;
  min_age: number;
  age_to_power: AgePower[];
  red_flags: string[];
  min_screening_ms: number;
  ladder: { n: string; logmar: number }[];
  symbols_per_level: number;
  pass_mark: number;
  impairment_logmar: number;
  near_distance_mm: number;
  test_field_margin_deg: number;
  start_level_index: number;
  min_stroke_px: number;
  distance_check_mm: number;
  distance_check_logmar: number;
  power_min: number;
  power_max: number;
  fit_check_level_index: number;
  min_answer_ms: number;
  plausible_px_per_mm_min: number;
  plausible_px_per_mm_max: number;
  practice_level_index: number;
  practice_symbols: number;
  practice_pass_mark: number;
};

const KEY = "readerops.active-protocol";

/**
 * The server's protocol in the phone's shape. Every number comes from the server; `ageGate` is
 * a phone-only testing switch the server doesn't hold, so it keeps the built-in value.
 */
export function toProtocol(server: ServerProtocol): Protocol {
  return {
    version: server.version,
    minAge: server.min_age,
    ageGate: DEFAULT_PROTOCOL.ageGate,
    ladder: server.ladder.map((level): LadderLevel => ({
      n: level.n,
      logMAR: level.logmar,
    })),
    symbolsPerLevel: server.symbols_per_level,
    passMark: server.pass_mark,
    impairmentLogMAR: server.impairment_logmar,
    nearDistanceMm: server.near_distance_mm,
    testFieldMarginDeg: server.test_field_margin_deg,
    startLevelIndex: server.start_level_index,
    renderFloorPx: server.min_stroke_px,
    distanceCheckMm: server.distance_check_mm,
    distanceCheckLogMAR: server.distance_check_logmar,
    powerRange: { min: server.power_min, max: server.power_max },
    fitCheckLevelIndex: server.fit_check_level_index,
    minAnswerMs: server.min_answer_ms,
    minScreeningMs: server.min_screening_ms,
    plausiblePxPerMm: {
      min: server.plausible_px_per_mm_min,
      max: server.plausible_px_per_mm_max,
    },
    ageToPower: server.age_to_power,
    redFlags: server.red_flags,
    practice: {
      levelIndex: server.practice_level_index,
      symbols: server.practice_symbols,
      passMark: server.practice_pass_mark,
    },
  };
}

/** The protocol saved on this phone, or null before the first download. */
export function savedProtocol(): Protocol | null {
  try {
    return JSON.parse(
      window.localStorage.getItem(KEY) ?? "null",
    ) as Protocol | null;
  } catch {
    return null;
  }
}

/** Downloads the active protocol and saves it for offline use. Throws ApiError on failure. */
export async function downloadProtocol(
  signal?: AbortSignal,
): Promise<Protocol> {
  const { data } = await apiRequest<{ data: ServerProtocol }>(
    "/api/protocol/active",
    {
      signal,
    },
  );
  const protocol = toProtocol(data);
  window.localStorage.setItem(KEY, JSON.stringify(protocol));
  return protocol;
}
