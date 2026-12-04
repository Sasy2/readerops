/**
 * The protocol editor (#99, A-08 to A-14, A-68 to A-83): the shape the API returns, the form
 * the editor keeps, and the light checks done before saving. The server runs every rule that
 * could stop a screening (docs/api.md > POST /api/admin/protocol-versions); its 422 messages are
 * keyed by the same paths used here (`ladder.3.logmar`), so they show on the right field.
 */

import type { BadgeTone } from "@readerops/ui/Badge";

/** ProtocolVersionResource (GET /api/admin/protocol-versions). */
export type ProtocolVersion = {
  id: number;
  version: string;
  status: "draft" | "published";
  is_active: boolean;
  age_to_power: { from: number; to: number; power: number }[];
  red_flags: string[];
  ladder: { n: string; logmar: number }[];
  reviewer_name: string | null;
  reviewed_on: string | null;
  published_at: string | null;
  created_at: string;
  updated_at: string;
} & Record<ScalarField, number>;

/** Where a single-number field sits in the editor. */
export type FieldGroup = "customers" | "ladder" | "fit" | "device" | "timing";

/** Every single-number field. `kind` decides whether decimals are allowed. */
export const SCALAR_FIELDS = [
  {
    key: "min_age",
    group: "customers",
    label: "Youngest customer",
    unit: "years",
    kind: "integer",
    hint: "Never under 18. Q-02 (35 or 40) is still open.",
  },
  {
    key: "symbols_per_level",
    group: "ladder",
    label: "Symbols per level",
    unit: "symbols",
    kind: "integer",
  },
  {
    key: "pass_mark",
    group: "ladder",
    label: "Correct answers to pass a level",
    unit: "answers",
    kind: "integer",
    hint: "No more than the symbols per level.",
  },
  {
    key: "impairment_logmar",
    group: "ladder",
    label: "Impaired when worse than",
    unit: "logMAR",
    kind: "decimal",
  },
  {
    key: "start_level_index",
    group: "ladder",
    label: "First level shown",
    kind: "level",
  },
  {
    key: "practice_level_index",
    group: "ladder",
    label: "Practice level",
    kind: "level",
  },
  {
    key: "practice_symbols",
    group: "ladder",
    label: "Practice symbols",
    unit: "symbols",
    kind: "integer",
  },
  {
    key: "practice_pass_mark",
    group: "ladder",
    label: "Correct practice answers to go on",
    unit: "answers",
    kind: "integer",
  },
  {
    key: "power_min",
    group: "fit",
    label: "Lowest lens power",
    unit: "dioptres",
    kind: "decimal",
    hint: "In steps of 0.25.",
  },
  {
    key: "power_max",
    group: "fit",
    label: "Highest lens power",
    unit: "dioptres",
    kind: "decimal",
    hint: "In steps of 0.25.",
  },
  {
    key: "fit_check_level_index",
    group: "fit",
    label: "Level the fit must reach",
    kind: "level",
  },
  {
    key: "near_distance_mm",
    group: "device",
    label: "Reading distance",
    unit: "mm",
    kind: "integer",
  },
  {
    key: "distance_check_mm",
    group: "device",
    label: "Distance check distance",
    unit: "mm",
    kind: "integer",
  },
  {
    key: "distance_check_logmar",
    group: "device",
    label: "Distance check level",
    unit: "logMAR",
    kind: "decimal",
  },
  {
    key: "test_field_margin_deg",
    group: "device",
    label: "White margin around the symbol",
    unit: "degrees",
    kind: "decimal",
  },
  {
    key: "min_stroke_px",
    group: "device",
    label: "Thinnest stroke the screen must draw",
    unit: "device pixels",
    kind: "decimal",
    hint: "Q-41 is still open.",
  },
  {
    key: "plausible_px_per_mm_min",
    group: "device",
    label: "Lowest believable calibration",
    unit: "px per mm",
    kind: "decimal",
  },
  {
    key: "plausible_px_per_mm_max",
    group: "device",
    label: "Highest believable calibration",
    unit: "px per mm",
    kind: "decimal",
  },
  {
    key: "min_screening_ms",
    group: "timing",
    label: "Flag a screening faster than",
    unit: "milliseconds",
    kind: "integer",
  },
  {
    key: "min_answer_ms",
    group: "timing",
    label: "Flag an answer faster than",
    unit: "milliseconds",
    kind: "integer",
  },
] as const satisfies readonly {
  key: string;
  group: FieldGroup;
  label: string;
  unit?: string;
  kind: "integer" | "decimal" | "level";
  hint?: string;
}[];

export type ScalarField = (typeof SCALAR_FIELDS)[number]["key"];

/** The editor's copy of a version: every number kept as typed, so half-typed values survive. */
export type ProtocolForm = {
  version: string;
  scalars: Record<ScalarField, string>;
  ageToPower: { from: string; to: string; power: string }[];
  redFlags: string[];
  ladder: { n: string; logmar: string }[];
};

/** Field errors, keyed by the API's path (`min_age`, `ladder.2.logmar`). */
export type ProtocolErrors = Record<string, string | undefined>;

export function toForm(version: ProtocolVersion): ProtocolForm {
  return {
    version: version.version,
    scalars: Object.fromEntries(
      SCALAR_FIELDS.map(({ key }) => [key, String(version[key])]),
    ) as Record<ScalarField, string>,
    ageToPower: version.age_to_power.map((row) => ({
      from: String(row.from),
      to: String(row.to),
      power: row.power.toFixed(2),
    })),
    redFlags: [...version.red_flags],
    ladder: version.ladder.map((level) => ({
      n: level.n,
      logmar: String(level.logmar),
    })),
  };
}

/** Body of POST and PUT /api/admin/protocol-versions, from a form that passed validateForm. */
export function toBody(form: ProtocolForm) {
  return {
    version: form.version.trim(),
    ...Object.fromEntries(
      SCALAR_FIELDS.map(({ key }) => [key, Number(form.scalars[key])]),
    ),
    age_to_power: form.ageToPower.map((row) => ({
      from: Number(row.from),
      to: Number(row.to),
      power: Number(row.power),
    })),
    red_flags: form.redFlags.map((question) => question.trim()),
    ladder: form.ladder.map((level) => ({
      n: level.n.trim(),
      logmar: Number(level.logmar),
    })),
  };
}

const INTEGER = /^-?\d+$/;
const DECIMAL = /^-?\d+(\.\d+)?$/;

function numberError(text: string, kind: "integer" | "decimal" | "level") {
  const value = text.trim();
  if (!value) return kind === "level" ? "Choose a level" : "Enter a number";
  if (kind === "decimal" && !DECIMAL.test(value))
    return "Use a number, like 0.3";
  if (kind !== "decimal" && !INTEGER.test(value)) return "Use a whole number";
  return undefined;
}

/**
 * Checks that every value is filled in and is a number, before the server checks the rest. Empty
 * when the form can be sent.
 */
export function validateForm(form: ProtocolForm): ProtocolErrors {
  const errors: ProtocolErrors = {};
  if (!/^\d+\.\d+\.\d+$/.test(form.version.trim())) {
    errors.version = "Use three numbers, like 1.1.0";
  }
  for (const { key, kind } of SCALAR_FIELDS) {
    const found = numberError(form.scalars[key], kind);
    if (found) errors[key] = found;
  }
  if (form.ageToPower.length === 0)
    errors.age_to_power = "Add at least one age row";
  form.ageToPower.forEach((row, index) => {
    for (const part of ["from", "to"] as const) {
      const found = numberError(row[part], "integer");
      if (found) errors[`age_to_power.${index}.${part}`] = found;
    }
    const power = numberError(row.power, "decimal");
    if (power) errors[`age_to_power.${index}.power`] = power;
  });
  if (form.redFlags.length === 0)
    errors.red_flags = "Add at least one question";
  form.redFlags.forEach((question, index) => {
    if (!question.trim()) errors[`red_flags.${index}`] = "Write the question";
  });
  if (form.ladder.length < 2) errors.ladder = "Add at least two levels";
  form.ladder.forEach((level, index) => {
    if (!level.n.trim())
      errors[`ladder.${index}.n`] = "Enter the name, like N10";
    const logmar = numberError(level.logmar, "decimal");
    if (logmar) errors[`ladder.${index}.logmar`] = logmar;
  });
  return errors;
}

/** True when any field has an error. */
export function hasProtocolErrors(errors: ProtocolErrors): boolean {
  return Object.values(errors).some(Boolean);
}

/** The server's 422 details, first message per field. */
export function serverProtocolErrors(
  details: Record<string, string[]> | null,
): ProtocolErrors {
  return Object.fromEntries(
    Object.entries(details ?? {}).map(([key, messages]) => [key, messages[0]]),
  );
}

/** A new draft's version: one minor step above the highest so far, e.g. 1.2.0 → 1.3.0. */
export function nextVersion(versions: string[]): string {
  const highest = versions
    .map((version) => version.split(".").map(Number))
    .filter((parts) => parts.length === 3 && parts.every(Number.isInteger))
    .sort((a, b) => b[0] - a[0] || b[1] - a[1] || b[2] - a[2])[0];
  return highest ? `${highest[0]}.${highest[1] + 1}.0` : "1.0.0";
}

/** The status an admin needs: which version screenings use now (A-13). */
export function versionStatus(version: ProtocolVersion): {
  label: string;
  tone: BadgeTone;
} {
  if (version.is_active) return { label: "Active", tone: "success" };
  if (version.status === "published")
    return { label: "Replaced", tone: "neutral" };
  return { label: "Draft", tone: "info" };
}

export type PublishErrors = { reviewerName?: string; reviewedOn?: string };

/** A-68: publishing needs who reviewed it and when (not in the future). Blocked here too. */
export function validatePublish(
  reviewerName: string,
  reviewedOn: string,
  today: string,
): PublishErrors {
  const errors: PublishErrors = {};
  if (!reviewerName.trim())
    errors.reviewerName = "Enter who reviewed this version";
  else if (reviewerName.trim().length > 120)
    errors.reviewerName = "Use 120 characters or fewer";
  if (!reviewedOn) errors.reviewedOn = "Choose the day they reviewed it";
  else if (reviewedOn > today)
    errors.reviewedOn = "Choose today or an earlier day";
  return errors;
}
