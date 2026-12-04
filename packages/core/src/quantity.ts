/**
 * Checks a typed number of pairs: a whole number from `min` to `max`. Returns the message
 * saying what to fix, or undefined when it is fine. Used by every stock form.
 */
export function quantityError(
  text: string,
  max: number,
  min = 1,
): string | undefined {
  const value = text.trim();
  if (!value) return "Enter the number of pairs";
  if (!/^\d+$/.test(value)) return "Use a whole number, like 20";
  const pairs = Number(value);
  if (pairs < min) return `Enter at least ${min}`;
  if (pairs > max) return `Enter ${max.toLocaleString("en-GH")} or fewer`;
  return undefined;
}
