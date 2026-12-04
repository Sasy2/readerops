/**
 * Returns and write-offs (#97, A-26, A-27): stock coming back to the store from a distributor,
 * or removed because it is lost, broken or stolen. Both are all or nothing on the server.
 * Shapes follow docs/api.md > POST /api/admin/stock/returns and /stock/write-offs.
 */

import {
  hasReceiptErrors,
  receiptBody,
  serverReceiptErrors,
  validateReceipt,
  type ReceiptErrors,
  type ReceiptLine,
} from "./stock";

export type AdjustmentKind = "return" | "write-off";

/** Where a write-off comes from: Eyecon's store, or a distributor's stock. */
export const STORE = "store";

export type AdjustmentForm = {
  /** A distributor id, or STORE (write-offs only). "" until chosen. */
  source: string;
  lines: ReceiptLine[];
  /** A return's optional note, or a write-off's required reason. */
  text: string;
};

export type AdjustmentErrors = ReceiptErrors & { source?: string };

const MAX_TEXT = 255;

/** Checks the form before anything is sent. Lines use the same rules as a delivery. */
export function validateAdjustment(
  kind: AdjustmentKind,
  form: AdjustmentForm,
): AdjustmentErrors {
  const errors: AdjustmentErrors = validateReceipt(form.lines, form.text);
  if (!form.source) {
    errors.source =
      kind === "return"
        ? "Choose who is returning stock"
        : "Choose where the stock was";
  }
  // A-27: a write-off always says why.
  if (kind === "write-off" && !form.text.trim())
    errors.note = "Say why this stock is written off";
  else if (form.text.trim().length > MAX_TEXT)
    errors.note = "Use 255 characters or fewer";
  return errors;
}

export function hasAdjustmentErrors(errors: AdjustmentErrors): boolean {
  return Boolean(errors.source) || hasReceiptErrors(errors);
}

/** Body and path for the form, once it passed validateAdjustment. */
export function adjustmentRequest(kind: AdjustmentKind, form: AdjustmentForm) {
  const { items, note } = receiptBody(form.lines, form.text);
  const distributor =
    form.source === STORE ? {} : { distributor_id: form.source };
  return kind === "return"
    ? {
        path: "/api/admin/stock/returns",
        body: { ...distributor, items, note },
      }
    : {
        path: "/api/admin/stock/write-offs",
        body: { ...distributor, items, reason: note },
      };
}

/** The server's 422 details on the form, e.g. "The distributor holds only 0 pairs of this power." */
export function serverAdjustmentErrors(
  details: Record<string, string[]> | null,
  lineCount: number,
): AdjustmentErrors {
  const errors = serverReceiptErrors(details, lineCount);
  return {
    ...errors,
    note: details?.reason?.[0] ?? errors.note,
    source: details?.distributor_id?.[0],
  };
}
