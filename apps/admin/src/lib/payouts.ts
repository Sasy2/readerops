/**
 * Payouts (#102, A-48 to A-51): each distributor's monthly commission statement, the payout
 * CSV and "mark as paid". Amounts are whole pesewas (`@readerops/core/money`).
 *
 * TODO(#51, #52): the API is not built yet, so these functions answer with sample data kept in
 * memory, in the shapes proposed for #51 and #52. When the endpoints exist, each body becomes
 * one call to the API and the screens stay as they are.
 */

import { formatPesewas, pesewasToCedisText } from "@readerops/core/money";

/** One distributor's statement for one month (proposed: GET /api/admin/statements?month=). */
export type PayoutStatement = {
  id: string;
  /** The month the commission was earned, as YYYY-MM. */
  month: string;
  distributor: { id: string; full_name: string; phone: string };
  /** A-48: verified commission only. This is what gets paid. */
  verified_pesewas: number;
  /** Commission whose sale still has a quality flag to review: not paid this time. */
  pending_pesewas: number;
  sales_count: number;
  status: "unpaid" | "paid";
  /** A-51: set when an admin marks the statement paid. */
  paid_on: string | null;
  payment_reference: string | null;
};

/** The payout CSV for a month (A-50): who to pay, their phone, and how much. */
export type PayoutCsv = { filename: string; text: string };

/** The longest payment reference accepted, e.g. a mobile money transaction ID. */
export const REFERENCE_MAX_LENGTH = 100;

/** Pause before sample answers, so loading states show as they will with the real API. */
const SAMPLE_DELAY_MS = 400;

/** Statements for `month` (YYYY-MM), sorted by distributor name. */
export async function listStatements(
  month: string,
): Promise<PayoutStatement[]> {
  await pause();
  return sampleStatements(month)
    .map((statement) => ({ ...statement }))
    .sort((a, b) =>
      a.distributor.full_name.localeCompare(b.distributor.full_name),
    );
}

/** A-51 (proposed: POST /api/admin/statements/{id}/paid): records how and when it was paid. */
export async function markStatementPaid(
  id: string,
  payment: { paid_on: string; payment_reference: string },
): Promise<PayoutStatement> {
  await pause();
  const statement = [...samples.values()]
    .flat()
    .find((candidate) => candidate.id === id);
  if (!statement) throw new Error("Statement not found");
  Object.assign(statement, { status: "paid", ...payment });
  return { ...statement };
}

/** A-50 (proposed: GET /api/admin/statements/csv?month=): the statements still to pay. */
export async function payoutCsv(month: string): Promise<PayoutCsv> {
  return buildPayoutCsv(month, await listStatements(month));
}

/**
 * The CSV the server will make, built here from the sample statements: unpaid statements with
 * something to pay, amounts in cedis with two decimals.
 */
export function buildPayoutCsv(
  month: string,
  statements: PayoutStatement[],
): PayoutCsv {
  const rows = statements
    .filter((row) => row.status === "unpaid" && row.verified_pesewas > 0)
    .map((row) => [
      row.distributor.full_name,
      row.distributor.phone,
      pesewasToCedisText(row.verified_pesewas),
    ]);
  const lines = [["Distributor", "Phone", "Amount (GHS)"], ...rows].map(
    (cells) => cells.map(csvCell).join(","),
  );
  return {
    filename: `readerops-payouts-${month}.csv`,
    text: `${lines.join("\r\n")}\r\n`,
  };
}

/**
 * One CSV cell. Quotes cells with commas, quotes or line breaks, and puts a ' before text that
 * starts with = + - or @, so a spreadsheet never runs a name as a formula (CSV injection).
 */
function csvCell(value: string): string {
  const safe = /^[=+\-@]/.test(value) ? `'${value}` : value;
  return /[",\r\n]/.test(safe) ? `"${safe.replace(/"/g, '""')}"` : safe;
}

/** What the totals at the top of the page add up to. */
export function payoutTotals(statements: PayoutStatement[]) {
  let toPay = 0;
  let paid = 0;
  let heldBack = 0;
  for (const statement of statements) {
    if (statement.status === "paid") paid += statement.verified_pesewas;
    else toPay += statement.verified_pesewas;
    heldBack += statement.pending_pesewas;
  }
  return { toPay, paid, heldBack };
}

/** The status word for a statement's badge. */
export function statementStatus(statement: PayoutStatement): {
  label: string;
  tone: "success" | "warning" | "neutral";
} {
  if (statement.status === "paid") return { label: "Paid", tone: "success" };
  if (statement.verified_pesewas === 0) {
    return { label: "Nothing to pay", tone: "neutral" };
  }
  return { label: "Unpaid", tone: "warning" };
}

export type PaymentErrors = { paidOn?: string; reference?: string };

/** Checks the mark-as-paid form; `body` is set only when there is nothing to fix. */
export function readPayment(
  paidOn: string,
  reference: string,
  today: string,
): {
  errors: PaymentErrors;
  body?: { paid_on: string; payment_reference: string };
} {
  const errors: PaymentErrors = {};
  const paymentReference = reference.trim();

  if (!paidOn) errors.paidOn = "Enter the day you paid";
  else if (paidOn > today) errors.paidOn = "The day cannot be in the future";

  if (!paymentReference) {
    errors.reference = "Enter the payment reference, like the transaction ID";
  } else if (paymentReference.length > REFERENCE_MAX_LENGTH) {
    errors.reference = `Use at most ${REFERENCE_MAX_LENGTH} characters`;
  }

  if (errors.paidOn || errors.reference) return { errors };
  return {
    errors,
    body: { paid_on: paidOn, payment_reference: paymentReference },
  };
}

/**
 * The last `count` finished months, newest first, as YYYY-MM. A month is paid after it ends,
 * so the current month is never offered.
 */
export function payoutMonths(today: Date, count = 12): string[] {
  return Array.from({ length: count }, (_, index) => {
    const date = new Date(
      Date.UTC(today.getUTCFullYear(), today.getUTCMonth() - 1 - index, 1),
    );
    return date.toISOString().slice(0, 7);
  });
}

/** "2026-11" → "November 2026". */
export function formatMonth(month: string): string {
  const [year, monthNumber] = month.split("-").map(Number);
  return new Date(Date.UTC(year, monthNumber - 1, 1)).toLocaleString("en-GH", {
    month: "long",
    year: "numeric",
    timeZone: "UTC",
  });
}

/** The confirmation line, e.g. "Paid Ama Mensah GH₵ 120.00". */
export function paidMessage(statement: PayoutStatement): string {
  return `Paid ${statement.distributor.full_name} ${formatPesewas(statement.verified_pesewas)}`;
}

function pause(): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, SAMPLE_DELAY_MS));
}

/** Sample statements per month, kept so "mark as paid" lasts until the page reloads. */
const samples = new Map<string, PayoutStatement[]>();

const SAMPLE_DISTRIBUTORS = [
  { id: "d-1", full_name: "Abena Owusu", phone: "0241234567" },
  { id: "d-2", full_name: "Kwame Asante", phone: "0201234567" },
  { id: "d-3", full_name: "Akosua Boateng", phone: "0551234567" },
  { id: "d-4", full_name: "Yaw Mensah", phone: "0271234567" },
  { id: "d-5", full_name: "Efua Darko", phone: "0501234567" },
];

function sampleStatements(month: string): PayoutStatement[] {
  const existing = samples.get(month);
  if (existing) return existing;

  // The newest month is unpaid, older months are paid, and some months have no statements,
  // so every state of the screen can be seen.
  const age = payoutMonths(new Date()).indexOf(month);
  const statements: PayoutStatement[] =
    age < 0 || age > 3
      ? []
      : SAMPLE_DISTRIBUTORS.map((distributor, index) => {
          const sales = (index * 3 + age * 2) % 7;
          const paid = age > 0;
          return {
            id: `${month}-${distributor.id}`,
            month,
            distributor,
            sales_count: sales,
            verified_pesewas: sales * 1000,
            pending_pesewas: index === 2 ? 2000 : 0,
            status: paid ? "paid" : "unpaid",
            paid_on: paid ? `${nextMonth(month)}-05` : null,
            payment_reference: paid
              ? `MM${month.replace("-", "")}0${index}`
              : null,
          };
        });
  samples.set(month, statements);
  return statements;
}

function nextMonth(month: string): string {
  const [year, monthNumber] = month.split("-").map(Number);
  return new Date(Date.UTC(year, monthNumber, 1)).toISOString().slice(0, 7);
}
