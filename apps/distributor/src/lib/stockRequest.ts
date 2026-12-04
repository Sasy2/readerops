/**
 * Asking for more stock (#108, D-24): the form's rules, kept out of the component so they can
 * be tested. Limits match the server (docs/api.md > POST /api/distributor/stock-requests).
 */

import { quantityError } from "@readerops/core/quantity";

/** The server takes 1 to 1000 pairs per request. */
const MAX_PAIRS = 1000;
const MAX_NOTE = 255;

export type StockRequestForm = {
  power: string;
  quantity: string;
  note: string;
};
export type StockRequestErrors = Partial<
  Record<keyof StockRequestForm, string>
>;

export const EMPTY_REQUEST: StockRequestForm = {
  power: "",
  quantity: "",
  note: "",
};

/** Checks the request before it is sent. Empty when it can be sent. */
export function validateStockRequest(
  form: StockRequestForm,
): StockRequestErrors {
  const errors: StockRequestErrors = {};
  if (!form.power) errors.power = "Choose a lens power";
  const quantity = quantityError(form.quantity, MAX_PAIRS);
  if (quantity) errors.quantity = quantity;
  if (form.note.trim().length > MAX_NOTE)
    errors.note = "Use 255 characters or fewer";
  return errors;
}

/** Body of POST /api/distributor/stock-requests. The server fills in who is asking. */
export function stockRequestBody(form: StockRequestForm) {
  return {
    lens_power: Number(form.power),
    quantity: Number(form.quantity),
    note: form.note.trim() || null,
  };
}

/** The server's 422 field errors on the form. */
export function serverStockRequestErrors(
  details: Record<string, string[]> | null,
): StockRequestErrors {
  return {
    power: details?.lens_power?.[0],
    quantity: details?.quantity?.[0],
    note: details?.note?.[0],
  };
}
