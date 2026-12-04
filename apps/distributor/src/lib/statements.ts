/**
 * Monthly commission statements (#120, A-15 to A-17): what the distributor earned each month
 * from verified sales, and whether Eyecon has paid it.
 *
 * Sample data until the server's #51 adds statements. That ticket has no documented response
 * yet, so this shape is the screen's assumption: switch it to the real one when #51 lands, and
 * the page says the numbers are samples. Amounts are whole pesewas (`@readerops/core/money`).
 */

export type StatementLine = {
  /** YYYY-MM-DD. */
  sold_on: string;
  /** Dioptres, e.g. 2.25. */
  lens_power: number;
  commission_pesewas: number;
};

export type Statement = {
  id: number;
  /** YYYY-MM. */
  month: string;
  commission_pesewas: number;
  status: "unpaid" | "paid";
  /** YYYY-MM-DD; null while unpaid. */
  paid_on: string | null;
  /** One per verified sale, oldest first. */
  lines: StatementLine[];
};

/** "2026-11" → "November 2026". */
export function formatMonth(month: string): string {
  const [year, monthNumber] = month.split("-").map(Number);
  if (!year || !monthNumber) return month;
  return new Date(Date.UTC(year, monthNumber - 1, 1)).toLocaleString("en-GH", {
    month: "long",
    year: "numeric",
    timeZone: "UTC",
  });
}

// TODO(#51): replace with useApiData on the statements endpoint #51 adds.
export function sampleStatements(): Statement[] {
  return [
    {
      id: 2,
      month: "2026-11",
      commission_pesewas: 3000,
      status: "unpaid",
      paid_on: null,
      lines: [
        { sold_on: "2026-11-04", lens_power: 1.5, commission_pesewas: 1000 },
        { sold_on: "2026-11-12", lens_power: 2, commission_pesewas: 1000 },
        { sold_on: "2026-11-27", lens_power: 2.5, commission_pesewas: 1000 },
      ],
    },
    {
      id: 1,
      month: "2026-10",
      commission_pesewas: 2000,
      status: "paid",
      paid_on: "2026-11-05",
      lines: [
        { sold_on: "2026-10-09", lens_power: 1.25, commission_pesewas: 1000 },
        { sold_on: "2026-10-21", lens_power: 2.25, commission_pesewas: 1000 },
      ],
    },
  ];
}
