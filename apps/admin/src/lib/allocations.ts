/**
 * Allocations (#96, A-19 to A-21, A-61): stock sent from the store to a distributor, pending
 * until they confirm what arrived. Shapes follow docs/api.md > Allocations.
 */

import type { BadgeTone } from "@readerops/ui/Badge";
import { validateReceipt, type ReceiptErrors, type ReceiptLine } from "./stock";

/** AllocationResource. */
export type Allocation = {
  id: number;
  distributor: { id: string; full_name: string };
  status: "pending" | "confirmed";
  lines: {
    lens_power: number;
    quantity: number;
    /** D-23: what the distributor confirmed; null while pending. */
    received_quantity: number | null;
  }[];
  total_quantity: number;
  /** A-61: YYYY-MM-DD. */
  repayment_due_on: string;
  note: string | null;
  confirmed_at: string | null;
  created_at: string;
};

export type AllocationForm = {
  distributorId: string;
  lines: ReceiptLine[];
  dueOn: string;
  note: string;
};

export type AllocationErrors = ReceiptErrors & {
  distributorId?: string;
  dueOn?: string;
};

/** Today as YYYY-MM-DD in the browser's time zone (Ghana is UTC all year). */
export function todayIso(now = new Date()): string {
  const local = new Date(now.getTime() - now.getTimezoneOffset() * 60_000);
  return local.toISOString().slice(0, 10);
}

/** Checks an allocation before it is sent: lines use the same rules as a delivery. */
export function validateAllocation(
  form: AllocationForm,
  today = todayIso(),
): AllocationErrors {
  const errors: AllocationErrors = validateReceipt(form.lines, form.note);
  if (!form.distributorId) errors.distributorId = "Choose a distributor";
  // A-61: the server refuses a due date in the past. ISO dates compare as text.
  if (!form.dueOn) errors.dueOn = "Choose the day they must pay by";
  else if (form.dueOn < today) errors.dueOn = "Choose today or a later day";
  return errors;
}

/** True when any field or line has an error. */
export function hasAllocationErrors(errors: AllocationErrors): boolean {
  return (
    Boolean(errors.distributorId || errors.dueOn || errors.note) ||
    errors.lines.some((line) => line.power || line.quantity)
  );
}

/** Body of POST /api/admin/allocations, from a form that passed validateAllocation. */
export function allocationBody(form: AllocationForm) {
  return {
    distributor_id: form.distributorId,
    lines: form.lines.map((line) => ({
      lens_power: Number(line.power),
      quantity: Number(line.quantity),
    })),
    repayment_due_on: form.dueOn,
    note: form.note.trim() || null,
  };
}

/**
 * The server's 422 field errors on the form, e.g. "Only 5 pairs of this power are free in the
 * store." on `lines.0.quantity`.
 */
export function serverAllocationErrors(
  details: Record<string, string[]> | null,
  lineCount: number,
): AllocationErrors {
  return {
    distributorId: details?.distributor_id?.[0],
    dueOn: details?.repayment_due_on?.[0],
    note: details?.note?.[0],
    lines: Array.from({ length: lineCount }, (_, index) => ({
      power: details?.[`lines.${index}.lens_power`]?.[0],
      quantity: details?.[`lines.${index}.quantity`]?.[0],
    })),
  };
}

/** A-20: pending until the distributor confirms what arrived. */
export function allocationStatus(allocation: Allocation): {
  label: string;
  tone: BadgeTone;
} {
  return allocation.status === "confirmed"
    ? { label: "Confirmed", tone: "success" }
    : { label: "Not confirmed", tone: "warning" };
}
