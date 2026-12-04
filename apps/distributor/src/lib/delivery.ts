/**
 * Confirming a stock delivery (#108, D-23): the form's rules, kept out of the component so they
 * can be tested. Limits match the server (docs/api.md > POST /api/distributor/allocations/{id}/confirm).
 */

import type { Allocation } from "@readerops/core/allocation";
import { quantityError } from "@readerops/core/quantity";

/** Pairs that arrived, typed per lens power, in the allocation's line order. */
export type DeliveryForm = string[];

/** A message per line, plus one for the whole delivery (e.g. no unit cost set yet). */
export type DeliveryErrors = { lines: (string | undefined)[]; form?: string };

/** Starts every line at the pairs sent: most deliveries arrive whole, so only a shortfall needs typing. */
export function deliveryForm(allocation: Allocation): DeliveryForm {
  return allocation.lines.map((line) => String(line.quantity));
}

/** D-23: 0 up to the pairs sent on each line. Empty `lines` messages when it can be sent. */
export function validateDelivery(
  allocation: Allocation,
  form: DeliveryForm,
): DeliveryErrors {
  return {
    lines: allocation.lines.map((line, index) =>
      quantityError(form[index] ?? "", line.quantity, 0),
    ),
  };
}

export function hasDeliveryErrors(errors: DeliveryErrors): boolean {
  return Boolean(errors.form) || errors.lines.some(Boolean);
}

/** A-41: pairs missing on a line, or 0 while the field is empty or not a whole number. */
export function shortfall(sent: number, typed: string): number {
  const value = typed.trim();
  // Number("") is 0, so an emptied field would otherwise read as "all missing".
  if (!/^\d+$/.test(value)) return 0;
  const received = Number(value);
  return received < sent ? sent - received : 0;
}

/** Body of POST /api/distributor/allocations/{id}/confirm: one line for every lens power. */
export function deliveryBody(allocation: Allocation, form: DeliveryForm) {
  return {
    lines: allocation.lines.map((line, index) => ({
      lens_power: line.lens_power,
      received_quantity: Number(form[index]),
    })),
  };
}

/**
 * The server's 422 details on the form. Per line: `lines.N.received_quantity` (more than sent,
 * or more than the store holds) and `lines.N.lens_power`. For the whole delivery: `lines` (a
 * power missing) and `unit_cost_pesewas` (Eyecon has not set a unit cost yet).
 */
export function serverDeliveryErrors(
  allocation: Allocation,
  details: Record<string, string[]> | null,
): DeliveryErrors {
  return {
    lines: allocation.lines.map(
      (_, index) =>
        details?.[`lines.${index}.received_quantity`]?.[0] ??
        details?.[`lines.${index}.lens_power`]?.[0],
    ),
    form: details?.unit_cost_pesewas
      ? "Eyecon has not set the price of a pair yet, so this delivery can't be added to what you owe. Call Eyecon, then try again."
      : details?.lines?.[0],
  };
}
