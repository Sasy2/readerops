/**
 * Prices, commission and unit cost (#100, A-15 to A-17, A-59). Amounts are whole pesewas in the
 * API and cedis on screen (`@readerops/core/money`). Shapes follow docs/api.md > price settings.
 */

import { parseCedis, pesewasToCedisText } from "@readerops/core/money";

export const PRICE_FIELDS = [
  {
    key: "retail_price_pesewas",
    label: "Selling price",
    hint: "What a customer pays for one pair (A-15)",
  },
  {
    key: "sale_commission_pesewas",
    label: "Commission per sale",
    hint: "What the distributor earns for each pair sold (A-16)",
  },
  {
    key: "second_pair_commission_pesewas",
    label: "Commission on a second pair",
    hint: "What they earn when the same customer buys another pair",
  },
  {
    key: "unit_cost_pesewas",
    label: "Unit cost",
    hint: "What a distributor owes for each pair they receive (A-17, A-60)",
  },
] as const;

export type PriceField = (typeof PRICE_FIELDS)[number]["key"];

/** PriceSettingResource. Every value is null until an admin first sets them (Q-05, Q-06). */
export type PriceSettings = Record<PriceField, number | null> & {
  updated_at: string | null;
};

export type PriceForm = Record<PriceField, string>;
export type PriceErrors = Partial<Record<PriceField, string>>;

/** The form's starting text: cedis with two decimals, or empty while a value is unset. */
export function toPriceForm(settings: PriceSettings): PriceForm {
  return Object.fromEntries(
    PRICE_FIELDS.map(({ key }) => {
      const value = settings[key];
      return [key, value === null ? "" : pesewasToCedisText(value)];
    }),
  ) as PriceForm;
}

/**
 * Reads every field as pesewas. The server needs all four (a whole number from 0), so each one
 * says what to fix; `body` is set only when all are valid.
 */
export function readPriceForm(form: PriceForm): {
  errors: PriceErrors;
  body?: Record<PriceField, number>;
} {
  const errors: PriceErrors = {};
  const body: Partial<Record<PriceField, number>> = {};
  for (const { key } of PRICE_FIELDS) {
    const parsed = parseCedis(form[key]);
    if ("error" in parsed) errors[key] = parsed.error;
    else body[key] = parsed.pesewas;
  }
  return Object.keys(errors).length
    ? { errors }
    : { errors, body: body as Record<PriceField, number> };
}

/** The server's 422 details on the fields. */
export function serverPriceErrors(
  details: Record<string, string[]> | null,
): PriceErrors {
  return Object.fromEntries(
    PRICE_FIELDS.map(({ key }) => [key, details?.[key]?.[0]]),
  );
}
