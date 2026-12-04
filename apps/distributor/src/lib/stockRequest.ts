/** The request-more-stock form (#108, D-24), kept out of the component so it can be tested. */

import { quantityError } from "@readerops/core/quantity";

export type StockRequestErrors = {
  power?: string;
  quantity?: string;
  note?: string;
};

/** Same bounds as the server (CreateStockRequestRequest): the cap catches a typed extra zero. */
const MAX_REQUESTED = 1000;
const MAX_NOTE = 255;

/** Checks the fields before anything is sent. Empty when all are fine. */
export function validateStockRequest(
  power: string,
  quantity: string,
  note: string,
): StockRequestErrors {
  const errors: StockRequestErrors = {};
  if (!power) errors.power = "Choose a lens power";
  const pairs = quantityError(quantity, MAX_REQUESTED);
  if (pairs) errors.quantity = pairs;
  if (note.trim().length > MAX_NOTE)
    errors.note = "Use 255 characters or fewer";
  return errors;
}

/** Body of POST /api/distributor/stock-requests. A blank note is left out. */
export function stockRequestBody(
  power: string,
  quantity: string,
  note: string,
) {
  return {
    lens_power: Number(power),
    quantity: Number(quantity),
    note: note.trim() || null,
  };
}

/** The server's 422 field errors on the form's fields. */
export function serverStockRequestErrors(
  details: Record<string, string[]> | null,
): StockRequestErrors {
  return {
    power: details?.lens_power?.[0],
    quantity: details?.quantity?.[0],
    note: details?.note?.[0],
  };
}
