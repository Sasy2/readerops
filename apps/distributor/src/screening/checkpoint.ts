import type { Calibration, ScreeningRecord } from "./types";

/**
 * Where a screening is, saved for this browser tab, so a reload carries on instead of starting
 * over. It is taken as each step starts: a reload resumes at the start of that step with what
 * the earlier steps recorded. Symbols from the half-done step are dropped and the step runs
 * again, so no symbol is ever recorded twice (S-68).
 *
 * sessionStorage belongs to this tab only and is gone when the tab closes. It is cleared when
 * the screening ends, is stopped, or a new one starts. It holds the screening record, which
 * never contains the phone number (X-14).
 */
export type Checkpoint = {
  /** The customer in `/test?customer=`; null for a customer typed in offline. */
  customerId: number | null;
  stepIndex: number;
  record: ScreeningRecord;
  calibration: Calibration | null;
};

const KEY = "readerops.screening-checkpoint";

export function saveCheckpoint(checkpoint: Checkpoint) {
  window.sessionStorage.setItem(KEY, JSON.stringify(checkpoint));
}

export function clearCheckpoint() {
  window.sessionStorage.removeItem(KEY);
}

/** The saved checkpoint for the customer in the URL, or null to start a new screening. */
export function readCheckpoint(
  customerId: number | null,
  stepCount: number,
): Checkpoint | null {
  if (typeof window === "undefined") return null;
  return checkpointFor(
    window.sessionStorage.getItem(KEY),
    customerId,
    stepCount,
  );
}

/**
 * Whether a saved checkpoint belongs to this screening: the same customer, past the first step
 * (nothing is measured before it), and a step the flow has. Anything else starts afresh.
 */
export function checkpointFor(
  raw: string | null,
  customerId: number | null,
  stepCount: number,
): Checkpoint | null {
  if (!raw) return null;
  try {
    const checkpoint = JSON.parse(raw) as Checkpoint;
    const valid =
      checkpoint.customerId === customerId &&
      checkpoint.record?.customer?.dateOfBirth &&
      Number.isInteger(checkpoint.stepIndex) &&
      checkpoint.stepIndex > 0 &&
      checkpoint.stepIndex < stepCount;
    return valid ? checkpoint : null;
  } catch {
    return null;
  }
}
