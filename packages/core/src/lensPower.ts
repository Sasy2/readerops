/**
 * A-78: the reading-glasses powers Eyecon fits and stocks, in dioptres. Same values as the
 * server (server/config/protocol.php: power_range 1.00 to 3.00, power_step 0.25) and the
 * screening protocol's powerRange; the server refuses any other power.
 */
export const LENS_POWER_RANGE = { min: 1.0, max: 3.0, step: 0.25 } as const;

/** Every stocked power, lowest first: 1, 1.25 … 3. */
export function stockedLensPowers(range = LENS_POWER_RANGE): number[] {
  // Count in quarter steps so floating point never drifts (0.1 + 0.2 style errors).
  const steps = Math.round((range.max - range.min) / range.step);
  return Array.from({ length: steps + 1 }, (_, index) =>
    Number((range.min + index * range.step).toFixed(2)),
  );
}

/** Reading glasses are plus lenses: 2.25 → "+2.25". */
export function formatLensPower(power: number): string {
  return `+${power.toFixed(2)}`;
}
