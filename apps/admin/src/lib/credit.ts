/**
 * Stock credit (#98, A-59, A-62 to A-67): what distributors owe for stock. Amounts are whole
 * pesewas (`@readerops/core/money`). Shapes follow docs/api.md > Stock credit.
 */

import type { BadgeTone } from "@readerops/ui/Badge";
import { formatDate } from "@readerops/core/formatDate";
import { formatPesewas, parseCedis } from "@readerops/core/money";

/** One row of GET /api/admin/credit. */
export type CreditBalance = {
  distributor: { id: string; full_name: string };
  balance_pesewas: number;
  /** A-64: due date of the oldest charge not yet paid; null when nothing is owed. */
  next_due_on: string | null;
  /** A-65: the next due date has passed. */
  overdue: boolean;
};

/** A-67: one append-only entry. Charges are positive, repayments and returns negative. */
export type CreditEntry = {
  id: number;
  type: "charge" | "repayment" | "return_credit";
  amount_pesewas: number;
  quantity: number | null;
  unit_cost_pesewas: number | null;
  allocation_id: number | null;
  due_on: string | null;
  paid_on: string | null;
  note: string | null;
  created_at: string;
};

/** GET /api/admin/distributors/{id}/credit. */
export type DistributorCredit = Omit<CreditBalance, "distributor"> & {
  entries: CreditEntry[];
};

/** The badge for a balance: overdue first (A-65), then owing, then settled. */
export function creditStatus(credit: Omit<CreditBalance, "distributor">): {
  label: string;
  tone: BadgeTone;
} {
  if (credit.overdue) return { label: "Overdue", tone: "danger" };
  if (credit.balance_pesewas > 0) return { label: "Owing", tone: "info" };
  return { label: "Paid up", tone: "success" };
}

/** What an entry was, in plain words, with its details. */
export function describeEntry(entry: CreditEntry): {
  title: string;
  detail: string;
} {
  const pairs = entry.quantity === 1 ? "1 pair" : `${entry.quantity} pairs`;
  const each =
    entry.unit_cost_pesewas === null
      ? ""
      : ` at ${formatPesewas(entry.unit_cost_pesewas)} each`;
  switch (entry.type) {
    case "charge":
      return {
        title: "Stock received",
        detail: `${pairs}${each}, due ${formatDate(entry.due_on)}`,
      };
    case "return_credit":
      return { title: "Stock returned", detail: `${pairs}${each}` };
    case "repayment":
      return {
        title: "Repayment",
        detail: [`Paid ${formatDate(entry.paid_on)}`, entry.note]
          .filter(Boolean)
          .join(". "),
      };
  }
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
