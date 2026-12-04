/**
 * Stock credit (A-59 to A-67, D-41 to D-43): what a distributor owes Eyecon for stock. Amounts
 * are whole pesewas (`./money`). Shapes follow docs/api.md > Stock credit.
 */
import { formatDate } from "./formatDate";
import { formatPesewas } from "./money";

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

/** One distributor's balance, as both apps receive it. */
export type CreditSummary = {
  balance_pesewas: number;
  /** A-64: due date of the oldest charge not yet paid; null when nothing is owed. */
  next_due_on: string | null;
  /** A-65: the next due date has passed. */
  overdue: boolean;
};

/** A balance with its entries, newest first (GET /api/admin/distributors/{id}/credit). */
export type CreditStatement = CreditSummary & { entries: CreditEntry[] };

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
