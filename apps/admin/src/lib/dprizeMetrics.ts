/**
 * The D-Prize metric set (#114, A-34) from GET /api/admin/metrics/dprize: the numbers the
 * funder's report needs, counts only. Same query as the usage view (`metricsPath`).
 */

/** The server's outcome of a person's latest screening in the period (S-69). */
export type OutcomeKey =
  | "buy"
  | "refer"
  | "blocked"
  | "no_correction_needed"
  | "incomplete"
  | "not_scored";

/** The `data` of GET /api/admin/metrics/dprize (docs/api.md). */
export type DPrizeMetrics = {
  period: { from: string; to: string; region_id: number | null };
  delivery_points: { open: number; selling: number };
  /** A-03 */
  distributors_trained: { in_period: number; to_date: number };
  /** Q-24: `rate` is 0 to 1, `null` when no one is judged yet. */
  hub_attrition: {
    trained: number;
    stopped: number;
    rate: number | null;
    stopped_after_days: number;
  };
  /** A-37 outreach and demand-building SMS. */
  demand_building: {
    activities: number;
    activity_people_reached: number;
    sms_sent: number;
    sms_people_reached: number;
  };
  screenings: {
    total: number;
    people: number;
    /** Each person once; sums to `people`. */
    people_by_outcome: Record<OutcomeKey, number>;
  };
  /** A-33, D-29 */
  sales: { people: number; first_pair: number; second_pair: number };
  /** A-45 */
  referrals: { made: number; completed: number };
};

/**
 * Outcomes in report order, worded for admins. S-75's "never a diagnosis" is about what
 * customers hear; these still say only what happened, not what is wrong with anyone's eyes.
 */
const OUTCOMES: { key: OutcomeKey; label: string }[] = [
  { key: "buy", label: "Fitted with reading glasses" },
  { key: "refer", label: "Referred to an eye care professional" },
  { key: "no_correction_needed", label: "No reading glasses needed" },
  { key: "blocked", label: "Could not be screened" },
  { key: "incomplete", label: "Screening did not finish" },
  { key: "not_scored", label: "Not scored by the server" },
];

export type OutcomeRow = {
  key: OutcomeKey;
  label: string;
  people: number;
  /** Share of everyone screened, 0 to 1; 0 when no one was screened. */
  share: number;
};

/**
 * One row per outcome, in a fixed order so a row never moves between periods. "Not scored"
 * only shows when someone has it: it is a screening stored before server scoring existed.
 */
export function outcomeRows(
  screenings: DPrizeMetrics["screenings"],
): OutcomeRow[] {
  return OUTCOMES.filter(
    ({ key }) => key !== "not_scored" || screenings.people_by_outcome[key] > 0,
  ).map(({ key, label }) => {
    const people = screenings.people_by_outcome[key] ?? 0;
    return {
      key,
      label,
      people,
      share: screenings.people === 0 ? 0 : people / screenings.people,
    };
  });
}

/** "12 of 31": a part and its whole, for pairs such as referrals completed of made. */
export function partOf(part: number, whole: number): string {
  return `${part.toLocaleString("en-GH")} of ${whole.toLocaleString("en-GH")}`;
}
