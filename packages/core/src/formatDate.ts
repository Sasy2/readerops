/** Ghana English dates, e.g. "4 Dec 2026". Empty for a missing or invalid date. */
export function formatDate(value: string | null | undefined): string {
  return format(value, { day: "numeric", month: "short", year: "numeric" });
}

/** Today as YYYY-MM-DD in the browser's time zone (Ghana is UTC all year), for date fields. */
export function todayIso(now = new Date()): string {
  const local = new Date(now.getTime() - now.getTimezoneOffset() * 60_000);
  return local.toISOString().slice(0, 10);
}

/** Date and time, e.g. "4 Dec 2026, 14:05". Empty for a missing or invalid date. */
export function formatDateTime(value: string | null | undefined): string {
  return format(value, {
    day: "numeric",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
  });
}

function format(
  value: string | null | undefined,
  options: Intl.DateTimeFormatOptions,
): string {
  if (!value) return "";
  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? ""
    : date.toLocaleString("en-GH", options);
}
