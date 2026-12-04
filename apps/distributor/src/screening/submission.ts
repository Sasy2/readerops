/**
 * Sending a finished screening to the server (#106, S-93, S-105): the request body and how the
 * server's outcome compares with the phone's. Shape: docs/api.md > POST /api/distributor/screenings.
 */
import type { ScreeningRecord, ScreeningResult } from "./types";

/**
 * The record in the API's snake_case, one to one, with the two changes docs/api.md names: the
 * customer goes as `customer_id`, and an unknown light level as `null`. The phone's own result
 * goes too, to compare (S-73); it is never trusted. Needs a customer the server knows.
 */
export function screeningBody(
  record: ScreeningRecord & { customer: { id: number } },
) {
  const calibration = record.calibration;
  return {
    id: record.id,
    idempotency_key: record.idempotencyKey,
    customer_id: record.customer.id,
    protocol_version: record.protocolVersion,
    calibration: calibration && {
      px_per_mm: calibration.pxPerMm,
      dpr: calibration.dpr,
      screen_width: calibration.screenWidth,
      screen_height: calibration.screenHeight,
      user_agent: calibration.userAgent,
      calibrated_at: calibration.calibratedAt,
      smallest_drawable_index: calibration.smallestDrawableIndex,
    },
    started_at: record.startedAt,
    ended_at: record.endedAt ?? null,
    step_times: record.stepTimes,
    brightness_confirmed: record.brightnessConfirmed,
    ambient_lux: record.ambientLux === "unknown" ? null : record.ambientLux,
    distance_string_confirmed: record.distanceStringConfirmed,
    near_string_confirmed: record.nearStringConfirmed,
    red_flag_answers: record.redFlagAnswers,
    // S-69: raw records only, never a correctness value.
    symbols: record.symbols.map((symbol) => ({
      sequence: symbol.sequence,
      phase: symbol.phase,
      level_index: symbol.levelIndex,
      n: symbol.n,
      logmar: symbol.logMAR,
      eye: symbol.eye ?? null,
      pinhole: symbol.pinhole ?? null,
      lens_power: symbol.lensPower ?? null,
      shown: symbol.shown,
      answered: symbol.answered,
      response_ms: symbol.responseMs,
      stroke_device_px: symbol.strokeDevicePx,
      shown_at: symbol.timestamp,
    })),
    fit_attempts: record.fitAttempts,
    recommended_power: record.recommendedPower,
    chosen_power: record.chosenPower,
    ladder: record.ladder && {
      smallest_passed_index: record.ladder.smallestPassedIndex,
      stop_reason: record.ladder.stopReason,
    },
    provisional: record.provisional,
  };
}

/** Whether the server can take this screening: only a customer registered on the server can. */
export function canSend(
  record: ScreeningRecord,
): record is ScreeningRecord & { customer: { id: number } } {
  return typeof record.customer.id === "number";
}

/** S-73: true when the server's outcome is not what the phone showed. */
export function differsFromPhone(
  record: ScreeningRecord,
  server: ScreeningResult,
): boolean {
  return record.provisional?.outcome !== server.outcome;
}
