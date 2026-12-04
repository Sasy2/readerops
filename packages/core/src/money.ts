/**
 * Money (A-15 to A-17, A-60): the API counts every amount in whole pesewas (GHS 1 = 100
 * pesewas), never as a decimal, so sums never pick up rounding errors (docs/api.md > price
 * settings). Screens show and take cedis.
 */

/** 5000 → "GH₵ 50.00". Negative amounts keep their sign: -500 → "-GH₵ 5.00". */
export function formatPesewas(pesewas: number): string {
  const cedis = (Math.abs(pesewas) / 100).toLocaleString("en-GH", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
  return `${pesewas < 0 ? "-" : ""}GH₵ ${cedis}`;
}

/** 5000 → "50.00", for a cedis field's starting value. */
export function pesewasToCedisText(pesewas: number): string {
  return (pesewas / 100).toFixed(2);
}

/**
 * Reads a typed cedis amount ("50", "50.5", "50.50") as whole pesewas, or says what to fix.
 * Works on the digits, not on floats, so "0.29" is exactly 29 pesewas.
 */
export function parseCedis(
  text: string,
  { min = 0 }: { min?: number } = {},
): { pesewas: number } | { error: string } {
  const value = text.trim().replace(/,/g, "");
  if (!value) return { error: "Enter an amount in cedis" };
  const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(value);
  if (!match) return { error: "Use cedis and pesewas, like 50.00" };
  const pesewas =
    Number(match[1]) * 100 + Number((match[2] ?? "").padEnd(2, "0"));
  if (pesewas < min) return { error: `Enter at least ${formatPesewas(min)}` };
  return { pesewas };
}
