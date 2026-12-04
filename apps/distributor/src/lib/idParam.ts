/**
 * The record id in a link such as `/test?customer=42` or `/stock?delivery=3`, or null when it is
 * missing or not a whole number, so a bad link never reaches the API.
 */
export function idFromParam(value: string | null): number | null {
  if (!value || !/^\d+$/.test(value)) return null;
  return Number(value);
}
