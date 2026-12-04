/**
 * The stock store's data and form rules (#95), kept out of the components so they can be tested.
 * Shapes follow docs/api.md > Stock.
 */

import { stockedLensPowers } from "@readerops/core/lensPower";
import { quantityError } from "@readerops/core/quantity";

/** A-23: one lens power in the store, with distributors, and in all. */
export type StockTotal = {
  lens_power: number;
  store: number;
  distributors: number;
  total: number;
  /** A-24: a distributor holding fewer pairs is low; null when no alert is set. */
  low_stock_threshold: number | null;
};

/** GET /api/admin/stock. */
export type StockTotalsResponse = {
  data: StockTotal[];
  totals: { store: number; distributors: number; total: number };
};

/** A-25: a distributor holding fewer pairs of a power than its threshold. */
export type LowStock = {
  distributor: { id: string; full_name: string };
  lens_power: number;
  quantity: number;
  low_stock_threshold: number;
};

/** 1 → "1 pair", 1200 → "1,200 pairs". */
export function formatPairs(count: number): string {
  return `${count.toLocaleString("en-GH")} ${count === 1 ? "pair" : "pairs"}`;
}

/**
 * Every stocked power, with zeros for those the server has no row for yet, so an admin can set
 * a threshold before the first delivery. A power only the server knows is kept too.
 */
export function withEveryPower(totals: StockTotal[]): StockTotal[] {
  const byPower = new Map(totals.map((row) => [row.lens_power, row]));
  for (const power of stockedLensPowers()) {
    if (!byPower.has(power)) {
      byPower.set(power, {
        lens_power: power,
        store: 0,
        distributors: 0,
        total: 0,
        low_stock_threshold: null,
      });
    }
  }
  return [...byPower.values()].sort((a, b) => a.lens_power - b.lens_power);
}

/** One line of the receive-stock form, as typed. `power` is "" until one is chosen. */
export type ReceiptLine = { power: string; quantity: string };
export type ReceiptLineErrors = { power?: string; quantity?: string };
export type ReceiptErrors = { lines: ReceiptLineErrors[]; note?: string };

/** Same bounds as the server (ReceiveStockRequest): the cap catches a typed extra zero. */
const MAX_RECEIVED = 100_000;
const MAX_NOTE = 255;

/** True when any line or the note has an error. */
export function hasReceiptErrors(errors: ReceiptErrors): boolean {
  return (
    Boolean(errors.note) ||
    errors.lines.some((line) => line.power || line.quantity)
  );
}

/** Checks a delivery before it is sent: every line has a power once and a whole number of pairs. */
export function validateReceipt(
  lines: ReceiptLine[],
  note: string,
): ReceiptErrors {
  const seen = new Set<string>();
  const lineErrors = lines.map((line) => {
    const errors: ReceiptLineErrors = {};
    if (!line.power) errors.power = "Choose a lens power";
    else if (seen.has(line.power))
      errors.power = "This power is already listed";
    seen.add(line.power);
    errors.quantity = quantityError(line.quantity, MAX_RECEIVED);
    return errors;
  });

  return {
    lines: lineErrors,
    note:
      note.trim().length > MAX_NOTE ? "Use 255 characters or fewer" : undefined,
  };
}

/** Body of POST /api/admin/stock/receipts, from lines that passed validateReceipt. */
export function receiptBody(lines: ReceiptLine[], note: string) {
  return {
    items: lines.map((line) => ({
      lens_power: Number(line.power),
      quantity: Number(line.quantity),
    })),
    note: note.trim() || null,
  };
}

/**
 * Puts the server's 422 field errors (`items.0.quantity`, `note`) on the form's lines.
 */
export function serverReceiptErrors(
  details: Record<string, string[]> | null,
  lineCount: number,
): ReceiptErrors {
  return {
    lines: Array.from({ length: lineCount }, (_, index) => ({
      power: details?.[`items.${index}.lens_power`]?.[0],
      quantity: details?.[`items.${index}.quantity`]?.[0],
    })),
    note: details?.note?.[0],
  };
}

/**
 * Reads the low-stock threshold field (A-24). Empty means "no alert" (null), which the
 * server accepts to turn the alert off for that power.
 */
export function parseThreshold(
  text: string,
): { value: number | null } | { error: string } {
  if (!text.trim()) return { value: null };
  const error = quantityError(text, MAX_RECEIVED, 0);
  return error ? { error } : { value: Number(text.trim()) };
}
