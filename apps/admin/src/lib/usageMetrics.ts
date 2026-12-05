/**
 * Usage metrics (#113, A-29 to A-33) from GET /api/admin/metrics/usage: counts only, for whole
 * days in Ghana time (UTC all year).
 */

/** One day of the daily series. */
export type UsageDay = {
  date: string;
  screenings: number;
  distributors: number;
};

/** The `data` of GET /api/admin/metrics/usage (docs/api.md). */
export type UsageMetrics = {
  period: { from: string; to: string; region_id: number | null };
  /** A-29: distributors who screened at least one person in the window ending on `to`. */
  active_distributors: {
    last_7_days: number;
    last_30_days: number;
    registered: number;
  };
  screenings: {
    total: number;
    /** A-30: per distributor, on the days they screened. `null` with no screenings. */
    per_distributor_per_day: number | null;
    by_day: UsageDay[];
  };
  /** A-31 */
  customers: { unique_screened: number; registered: number };
  /** A-32: `rate` is 0 to 1, `null` when no one was active before. */
  attrition: { active_before: number; lost: number; rate: number | null };
  /** A-33 */
  sales: { first_pair: number; second_pair: number };
};

/** The period buttons, in days ending today. 30 is the server's own default. */
export const PERIOD_DAYS = [7, 30, 90] as const;
export type PeriodDays = (typeof PERIOD_DAYS)[number];

/** The two metric views of the analytics page; both take the same query (docs/api.md). */
export type MetricsView = "usage" | "dprize";

/**
 * The request path of a metric view for `days` days ending on `today` (YYYY-MM-DD), for one
 * region or all.
 */
export function metricsPath(
  view: MetricsView,
  days: PeriodDays,
  today: string,
  regionId: string,
): string {
  const query = new URLSearchParams({
    from: addDays(today, -(days - 1)),
    to: today,
  });
  if (regionId) query.set("region_id", regionId);
  return `/api/admin/metrics/${view}?${query}`;
}

/** The server's file name prefix for each view's CSV (MetricsController). */
const CSV_NAMES: Record<MetricsView, string> = {
  usage: "usage-metrics",
  dprize: "dprize-metrics",
};

/**
 * A-35: the CSV download of what the page shows, and the name to save it under. The server's
 * `Content-Disposition` isn't readable across origins (only X-Request-Id and Retry-After are
 * exposed, TODO(#259)), so the name is built here the way the server builds it.
 */
export function metricsCsv(
  view: MetricsView,
  days: PeriodDays,
  today: string,
  regionId: string,
): { path: string; filename: string } {
  const from = addDays(today, -(days - 1));
  return {
    path: `${metricsPath(view, days, today, regionId)}&format=csv`,
    filename: `${CSV_NAMES[view]}-${from}-to-${today}.csv`,
  };
}

/** `date` (YYYY-MM-DD) moved by `days`, counted in UTC so no day is skipped or repeated. */
export function addDays(date: string, days: number): string {
  const moved = new Date(`${date}T00:00:00Z`);
  moved.setUTCDate(moved.getUTCDate() + days);
  return moved.toISOString().slice(0, 10);
}

/** A 0 to 1 rate as a whole percentage, e.g. 0.13 → "13%"; a dash when there is none. */
export function formatRate(rate: number | null): string {
  return rate === null ? "–" : `${Math.round(rate * 100)}%`;
}

/** Screenings per distributor per day with one decimal, e.g. 3.2; a dash when there is none. */
export function formatPerDay(value: number | null): string {
  return value === null ? "–" : value.toFixed(1);
}

/** "8 screenings", "1 screening": a count with its word. */
export function plural(count: number, word: string): string {
  return `${count.toLocaleString("en-GH")} ${word}${count === 1 ? "" : "s"}`;
}

/**
 * The top of the chart's scale: the busiest day rounded up to a round number, so the gridline
 * labels read 0, half and top without odd values. At least 4, so a quiet period isn't drawn
 * as if one screening were a lot.
 */
export function chartTop(days: UsageDay[]): number {
  const busiest = Math.max(4, ...days.map((day) => day.screenings));
  const magnitude = 10 ** Math.floor(Math.log10(busiest));
  const step = [1, 2, 5, 10].find((n) => n * magnitude >= busiest) ?? 10;
  const top = step * magnitude;
  // Keep the half-way gridline a whole number.
  return top % 2 === 0 ? top : top * 2;
}

/** "Mon 3 Nov": a short day name for the chart's labels and tooltip. */
export function formatDay(date: string): string {
  return new Date(`${date}T00:00:00Z`).toLocaleDateString("en-GH", {
    weekday: "short",
    day: "numeric",
    month: "short",
    timeZone: "UTC",
  });
}
