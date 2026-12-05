/**
 * Quality flags and screening detail (#115, A-36, A-44, S-108 to S-116), from
 * GET /api/admin/quality-flags and GET /api/admin/screenings/{id}. A flag asks a person to look;
 * it never changed an outcome or blocked a sale.
 */

export type FlagType =
  | "too_fast"
  | "trial_too_fast"
  | "uncalibrated"
  | "implausible_calibration"
  | "old_calibration"
  | "lighting_out_of_range"
  | "no_distance_aid"
  | "below_render_floor"
  | "repeated_pattern"
  | "power_mismatch"
  | "too_many_registrations"
  | "shared_device"
  | "high_abandon_rate";

/** One flag (QualityFlagResource). `detail` holds the numbers that raised it, never a name. */
export type QualityFlag = {
  id: number;
  type: FlagType | string;
  detail: Record<string, unknown> | null;
  /** Missing on the flags inside a screening, which already name the distributor. */
  distributor?: { id: string; full_name: string };
  /** `null` for a flag about a distributor's pattern rather than one screening. */
  screening_id: string | null;
  created_at: string;
};

/** Every flag type with its name, grouped as the filter shows them (docs/architecture.md). */
export const FLAG_TYPES: {
  group: string;
  types: { type: FlagType; label: string }[];
}[] = [
  {
    group: "One screening",
    types: [
      { type: "too_fast", label: "Screening too fast" },
      { type: "trial_too_fast", label: "Trial answers too fast" },
      { type: "uncalibrated", label: "Phone not calibrated" },
      { type: "implausible_calibration", label: "Calibration looks wrong" },
      { type: "old_calibration", label: "Calibration too old" },
      { type: "lighting_out_of_range", label: "Lighting out of range" },
      { type: "no_distance_aid", label: "Distance string not used" },
      { type: "below_render_floor", label: "Symbols too small to draw" },
      { type: "repeated_pattern", label: "Answers repeat a pattern" },
      { type: "power_mismatch", label: "Power doesn't match" },
    ],
  },
  {
    group: "A distributor",
    types: [
      { type: "too_many_registrations", label: "Too many registrations" },
      { type: "shared_device", label: "Phone shared with others" },
      { type: "high_abandon_rate", label: "Many unfinished screenings" },
    ],
  },
];

const LABELS = new Map<string, string>(
  FLAG_TYPES.flatMap(({ types }) => types.map((t) => [t.type, t.label])),
);

/** The flag's name; an unknown type (added on the server later) reads as its words. */
export function flagLabel(type: string): string {
  return LABELS.get(type) ?? humanize(type);
}

/**
 * What the server saw, in plain words, e.g. "Took 15 s; the minimum is 20 s". Each type's
 * sentence uses the keys the server sends (App\Screening\IntegrityChecks, DistributorChecks);
 * anything else falls back to "name: value" lines, so no number is ever hidden.
 */
export function describeFlag(flag: QualityFlag): string[] {
  const d = flag.detail ?? {};
  const n = (key: string) => (typeof d[key] === "number" ? d[key] : null);
  const sentence = SENTENCES[flag.type]?.(d, n);
  if (sentence) return [sentence];
  return Object.entries(d).map(
    ([key, value]) => `${humanize(key)}: ${formatValue(value)}`,
  );
}

type Reader = (key: string) => number | null;

const SENTENCES: Record<
  string,
  (d: Record<string, unknown>, n: Reader) => string | null
> = {
  too_fast: (_, n) =>
    n("duration_ms") !== null && n("min_screening_ms") !== null
      ? `Took ${formatDuration(n("duration_ms")!)}; the minimum is ${formatDuration(n("min_screening_ms")!)}`
      : null,
  trial_too_fast: (_, n) =>
    n("count") !== null && n("min_answer_ms") !== null
      ? `${n("count")} trial ${n("count") === 1 ? "answer" : "answers"} faster than ${formatDuration(n("min_answer_ms")!)}`
      : null,
  uncalibrated: () => "The phone had no saved calibration",
  implausible_calibration: (_, n) =>
    n("px_per_mm") !== null
      ? `${n("px_per_mm")} px per mm; expected ${n("min")} to ${n("max")}`
      : null,
  old_calibration: (_, n) =>
    n("age_days") !== null
      ? `Calibrated ${n("age_days")} days before; the limit is ${n("max_age_days")}`
      : null,
  lighting_out_of_range: (_, n) =>
    n("lux") !== null
      ? `${n("lux")} lux; expected ${n("min")} to ${n("max")}`
      : null,
  no_distance_aid: (d) =>
    Array.isArray(d.checks)
      ? `String not confirmed for the ${d.checks.join(" and ")} check`
      : null,
  below_render_floor: (_, n) =>
    n("count") !== null
      ? `${n("count")} ${n("count") === 1 ? "symbol" : "symbols"} thinner than ${n("min_stroke_px")} px`
      : null,
  repeated_pattern: (d, n) =>
    Array.isArray(d.pattern)
      ? `${n("answers")} answers repeat ${d.pattern.join(", ")}`
      : null,
  power_mismatch: (_, n) => {
    const parts = [];
    if (n("recommended_power") !== null) {
      parts.push(
        `started at ${formatPower(n("recommended_power")!)}, the age table says ${formatPower(n("age_table_power")!)}`,
      );
    }
    if (n("chosen_power") !== null) {
      parts.push(
        `chose ${formatPower(n("chosen_power")!)}, the fit confirmed ${formatPower(n("fit_power")!)}`,
      );
    }
    return parts.length ? capitalise(parts.join("; ")) : null;
  },
  too_many_registrations: (_, n) =>
    n("registrations") !== null
      ? `${n("registrations")} customers registered in an hour; the limit is ${n("max_per_hour")}`
      : null,
  shared_device: (d) =>
    Array.isArray(d.other_distributor_ids)
      ? `The same phone also screened for ${d.other_distributor_ids.length} other ${d.other_distributor_ids.length === 1 ? "distributor" : "distributors"}`
      : null,
  high_abandon_rate: (_, n) =>
    n("incomplete") !== null
      ? `${n("incomplete")} of ${n("screenings")} screenings unfinished in ${n("days")} days (${Math.round(n("rate")! * 100)}%; the limit is ${Math.round(n("max_rate")! * 100)}%)`
      : null,
};

export type FlagFilters = {
  type: string;
  distributorId: string;
  from: string;
  to: string;
};

export const NO_FILTERS: FlagFilters = {
  type: "",
  distributorId: "",
  from: "",
  to: "",
};

/** The list request for one page with the chosen filters; empty filters are left out. */
export function qualityFlagsPath(filters: FlagFilters, page: number): string {
  const query = new URLSearchParams({ page: String(page) });
  if (filters.type) query.set("type", filters.type);
  if (filters.distributorId) query.set("distributor_id", filters.distributorId);
  if (filters.from) query.set("from", filters.from);
  if (filters.to) query.set("to", filters.to);
  return `/api/admin/quality-flags?${query}`;
}

/** The dates must make a period the server accepts; returns what to fix, if anything. */
export function dateRangeError(filters: FlagFilters): string | undefined {
  if (filters.from && filters.to && filters.to < filters.from) {
    return "The end date must be on or after the start date";
  }
  return undefined;
}

/** The `data` of GET /api/admin/screenings/{id} (AdminScreeningResource). */
export type AdminScreening = {
  id: string;
  distributor: { id: string; full_name: string };
  /** Never the phone number (X-14). `name` is null once personal data is deleted. */
  customer: {
    id: string;
    name: string | null;
    date_of_birth: string;
    sex: string;
  };
  protocol_version: number | null;
  outcome: Outcome | null;
  outcome_reason: string | null;
  fit_power: number | null;
  provisional_outcome: Outcome | null;
  provisional_reason: string | null;
  started_at: string;
  ended_at: string | null;
  step_times: Record<string, string> | null;
  calibration: Record<string, unknown> | null;
  brightness_confirmed: boolean | null;
  ambient_lux: number | null;
  distance_string_confirmed: boolean | null;
  near_string_confirmed: boolean | null;
  red_flag_answers: { question: string; answer: boolean }[] | null;
  fit_attempts: { power: number; clarity: string | null }[] | null;
  recommended_power: number | null;
  chosen_power: number | null;
  symbols: ScreeningSymbol[];
  quality_flags: QualityFlag[];
  created_at: string;
};

export type Outcome =
  "BUY" | "REFER" | "BLOCKED" | "NO_CORRECTION_NEEDED" | "INCOMPLETE";

export type ScreeningSymbol = {
  sequence: number;
  phase: string;
  level_index: number | null;
  n: number | null;
  logmar: number | null;
  eye: string | null;
  pinhole: boolean | null;
  lens_power: number | null;
  shown: string;
  answered: string | null;
  response_ms: number | null;
  stroke_device_px: number | null;
  shown_at: string | null;
};

/** What happened, for an admin; it says what was decided, never what is wrong with anyone's eyes. */
const OUTCOME_LABELS: Record<Outcome, string> = {
  BUY: "Fitted with reading glasses",
  REFER: "Referred to an eye care professional",
  BLOCKED: "Could not be screened",
  NO_CORRECTION_NEEDED: "No reading glasses needed",
  INCOMPLETE: "Did not finish",
};

export function outcomeLabel(outcome: Outcome | null): string {
  return outcome ? OUTCOME_LABELS[outcome] : "Not scored by the server";
}

export type TimelineStep = {
  step: string;
  startedAt: string;
  /** Until the next step started, or the screening ended; null for the last with no end. */
  durationMs: number | null;
};

/**
 * The phone's step times in the order they happened, each with how long it lasted. Steps are
 * sorted by time, not by name, so a step that ran twice still reads in order.
 */
export function stepTimeline(
  stepTimes: Record<string, string> | null,
  endedAt: string | null,
): TimelineStep[] {
  const steps = Object.entries(stepTimes ?? {})
    .map(([step, startedAt]) => ({
      step,
      startedAt,
      at: Date.parse(startedAt),
    }))
    .filter(({ at }) => !Number.isNaN(at))
    .sort((a, b) => a.at - b.at);
  const end = endedAt ? Date.parse(endedAt) : NaN;

  return steps.map(({ step, startedAt, at }, index) => {
    const next = steps[index + 1]?.at ?? end;
    return {
      step,
      startedAt,
      durationMs: Number.isNaN(next) ? null : Math.max(0, next - at),
    };
  });
}

/** "15 s", "2 min 5 s", "1 h 3 min". */
export function formatDuration(ms: number): string {
  const seconds = Math.round(ms / 1000);
  if (seconds < 60) return `${seconds} s`;
  const minutes = Math.floor(seconds / 60);
  if (minutes < 60) {
    return seconds % 60 ? `${minutes} min ${seconds % 60} s` : `${minutes} min`;
  }
  return `${Math.floor(minutes / 60)} h ${minutes % 60} min`;
}

/** Whole years between a birth date and a day, both YYYY-MM-DD or ISO. */
export function ageOn(dateOfBirth: string, on: string): number {
  const born = new Date(dateOfBirth);
  const day = new Date(on);
  let age = day.getUTCFullYear() - born.getUTCFullYear();
  const beforeBirthday =
    day.getUTCMonth() < born.getUTCMonth() ||
    (day.getUTCMonth() === born.getUTCMonth() &&
      day.getUTCDate() < born.getUTCDate());
  if (beforeBirthday) age -= 1;
  return age;
}

/** Lens powers as dioptres with a sign, e.g. +1.50. */
export function formatPower(power: number): string {
  return `${power > 0 ? "+" : ""}${power.toFixed(2)}`;
}

/** "red_flags" → "Red flags": a code the server sends, as words. */
export function humanize(code: string): string {
  return capitalise(code.replace(/[_-]+/g, " ").trim());
}

function capitalise(text: string): string {
  return text.charAt(0).toUpperCase() + text.slice(1);
}

function formatValue(value: unknown): string {
  if (Array.isArray(value)) return value.join(", ");
  if (value === null || value === undefined) return "–";
  if (typeof value === "object") return JSON.stringify(value);
  return String(value);
}
