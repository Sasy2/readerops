/**
 * The audit log (#103, A-55, A-56): every create, update and delete of an audited record,
 * read only. Shapes follow docs/api.md > GET /api/admin/audit-logs.
 */

export type AuditAction = "created" | "updated" | "deleted";

export type AuditEntry = {
  id: number;
  /** Null for changes the system made. */
  user_id: string | null;
  action: AuditAction;
  entity_type: string;
  entity_id: string;
  old_values: Record<string, unknown> | null;
  new_values: Record<string, unknown> | null;
  created_at: string;
};

/** The search form, as typed. Empty means "any". */
export type AuditFilters = {
  userId: string;
  action: "" | AuditAction;
  from: string;
  to: string;
};

export const NO_FILTERS: AuditFilters = {
  userId: "",
  action: "",
  from: "",
  to: "",
};

export const ACTIONS: { value: AuditAction; label: string }[] = [
  { value: "created", label: "Added" },
  { value: "updated", label: "Changed" },
  { value: "deleted", label: "Removed" },
];

/** `to` before `from` is refused by the server too; say it next to the field first. */
export function filterErrors(filters: AuditFilters): { to?: string } {
  return filters.from && filters.to && filters.to < filters.from
    ? { to: "Choose a day on or after the first one" }
    : {};
}

/** The query string for GET /api/admin/audit-logs, leaving out empty filters. */
export function auditQuery(filters: AuditFilters, page: number): string {
  const query = new URLSearchParams({ page: String(page) });
  if (filters.userId) query.set("user_id", filters.userId);
  if (filters.action) query.set("action", filters.action);
  if (filters.from) query.set("from", filters.from);
  if (filters.to) query.set("to", filters.to);
  return query.toString();
}

/** "price_settings" → "Price settings". */
export function humanize(name: string): string {
  const words = name.replaceAll("_", " ");
  return words.charAt(0).toUpperCase() + words.slice(1);
}

function show(value: unknown): string {
  if (value === null || value === undefined || value === "") return "empty";
  return typeof value === "object" ? JSON.stringify(value) : String(value);
}

/**
 * One line per changed field: "Name: Kumasi → Kumasi North" for an update, "Name: Kumasi" for
 * an add or a removal.
 */
export function describeChanges(entry: AuditEntry): string[] {
  const values =
    entry.action === "deleted" ? entry.old_values : entry.new_values;
  return Object.keys(values ?? {}).map((field) => {
    const label = humanize(field);
    if (entry.action !== "updated") return `${label}: ${show(values?.[field])}`;
    return `${label}: ${show(entry.old_values?.[field])} → ${show(entry.new_values?.[field])}`;
  });
}
