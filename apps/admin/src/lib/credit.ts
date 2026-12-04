/**
 * Stock credit (#98, A-59, A-62 to A-67): what distributors owe for stock. Amounts are whole
 * pesewas (`@readerops/core/money`). Shapes follow docs/api.md > Stock credit.
 */

import type { BadgeTone } from "@readerops/ui/Badge";
import type {
  CreditEntry,
  CreditStatement,
  CreditSummary,
} from "@readerops/core/credit";
import { formatPesewas, parseCedis } from "@readerops/core/money";

export type { CreditEntry };
export { describeEntry } from "@readerops/core/credit";

/** One row of GET /api/admin/credit. */
export type CreditBalance = CreditSummary & {
  distributor: { id: string; full_name: string };
};

/** GET /api/admin/distributors/{id}/credit. */
export type DistributorCredit = CreditStatement;

/** The badge for a balance: overdue first (A-65), then owing, then settled. */
export function creditStatus(credit: Omit<CreditBalance, "distributor">): {
  label: string;
  tone: BadgeTone;
} {
  if (credit.overdue) return { label: "Overdue", tone: "danger" };
  if (credit.balance_pesewas > 0) return { label: "Owing", tone: "info" };
  return { label: "Paid up", tone: "success" };
}

export type RepaymentErrors = {
  amount?: string;
  paidOn?: string;
  note?: string;
};

/**
 * A-62, A-63: checks a repayment. At least 1 pesewa, at most what they owe, paid today or
 * earlier. `body` is set only when every field is valid.
 */
export function readRepayment(
  amount: string,
  paidOn: string,
  note: string,
  owed: number,
  today: string,
): {
  errors: RepaymentErrors;
  body?: { amount_pesewas: number; paid_on: string; note: string | null };
} {
  const errors: RepaymentErrors = {};
  const parsed = parseCedis(amount, { min: 1 });
  if ("error" in parsed) errors.amount = parsed.error;
  else if (parsed.pesewas > owed) {
    errors.amount = `This is more than they owe (${formatPesewas(owed)})`;
  }
  if (!paidOn) errors.paidOn = "Choose the day they paid";
  else if (paidOn > today) errors.paidOn = "Choose today or an earlier day";
  if (note.trim().length > 255) errors.note = "Use 255 characters or fewer";

  if (errors.amount || errors.paidOn || errors.note || "error" in parsed) {
    return { errors };
  }
  return {
    errors,
    body: {
      amount_pesewas: parsed.pesewas,
      paid_on: paidOn,
      note: note.trim() || null,
    },
  };
}
