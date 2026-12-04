/**
 * What the signed-in distributor owes Eyecon for stock (#110, #228, D-41 to D-43), as
 * GET /api/distributor/credit returns it (docs/api.md > GET /api/distributor/credit).
 * Amounts are whole pesewas (`@readerops/core/money`).
 */
import type { CreditSummary } from "@readerops/core/credit";

/** D-42: one delivery not yet fully paid. */
export type UnpaidCharge = {
  allocation_id: number;
  /** Pairs charged. */
  quantity: number;
  /** What the delivery cost when it was charged. */
  amount_pesewas: number;
  /** What is still owed on it; the remaining amounts add up to the balance. */
  remaining_pesewas: number;
  /** YYYY-MM-DD (A-61). */
  due_on: string;
  /** A-65: the due day has passed. */
  overdue: boolean;
};

/** D-43: cash handed to Eyecon. `amount_pesewas` is positive here. */
export type Repayment = {
  id: number;
  amount_pesewas: number;
  /** YYYY-MM-DD. */
  paid_on: string | null;
  created_at: string;
};

/** The whole response's `data`. */
export type MyCredit = CreditSummary & {
  /** Oldest due date first. */
  unpaid_charges: UnpaidCharge[];
  /** Newest first. */
  repayments: Repayment[];
};

/** "4 pairs" / "1 pair". */
export function pairs(quantity: number): string {
  return quantity === 1 ? "1 pair" : `${quantity} pairs`;
}

/** What has been paid towards a delivery so far, never negative. */
export function paidSoFar(charge: UnpaidCharge): number {
  return Math.max(charge.amount_pesewas - charge.remaining_pesewas, 0);
}
