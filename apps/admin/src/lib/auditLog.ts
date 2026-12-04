/** The audit log (#103, A-55): the shape the API returns, filters and how a change is described. */

/** AuditLogResource (docs/api.md > Audit log). */
export type AuditLogEntry = {
  id: number;
  /** Who made the change; null when the system did. */
  user_id: string | null;
  action: AuditAction;
  /** The table that changed, e.g. "store_stock". */
  entity_type: string;
  entity_id: string | number;
  old_values: Record<string, unknown> | null;
  new_values: Record<string, unknown> | null;
  created_at: string;
};

export type AuditAction = "created" | "updated" | "deleted";

export const AUDIT_ACTIONS: { value: AuditAction; label: string }[] = [
  { value: "created", label: "Added" },
  { value: "updated", label: "Changed" },
  { value: "deleted", label: "Removed" },
];

/** The filter form, as typed: "" means "any". Dates are YYYY-MM-DD from <input type="date">. */
export type AuditFilters = {
  action: "" | AuditAction;
  from: string;
  to: string;
};

export const NO_FILTERS: AuditFilters = { action: "", from: "", to: "" };

/** The server refuses `to` before `from` (after_or_equal), so say so before sending. */
export function auditFilterError(filters: AuditFilters): string | undefined {
  if (filters.from && filters.to && filters.to < filters.from) {
    return "The end date must be on or after the start date";
  }
  return undefined;
}

/** GET /api/admin/audit-logs with only the filters that are set, and the page. */
export function auditLogPath(filters: AuditFilters, page: number): string {
  const query = new URLSearchParams();
  if (filters.action) query.set("action", filters.action);
  if (filters.from) query.set("from", filters.from);
  if (filters.to) query.set("to", filters.to);
  query.set("page", String(page));
  return `/api/admin/audit-logs?${query}`;
}

/** "store_stock" → "Store stock", so admins read words rather than table names. */
export function entityName(entityType: string): string {
  const words = entityType.replaceAll("_", " ");
  return words.charAt(0).toUpperCase() + words.slice(1);
}

/**
 * One line per changed field: "quantity: 40 → 70" for an update, "quantity: 40" when added or
 * removed. Timestamps are left out: every change has them and they say nothing new.
 */
export function describeChanges(entry: AuditLogEntry): string[] {
  const fields = new Set([
    ...Object.keys(entry.old_values ?? {}),
    ...Object.keys(entry.new_values ?? {}),
  ]);
  return [...fields]
    .filter((field) => field !== "created_at" && field !== "updated_at")
    .map((field) => {
      const before = entry.old_values?.[field];
      const after = entry.new_values?.[field];
      if (entry.action === "updated") {
        return `${field}: ${show(before)} → ${show(after)}`;
      }
      return `${field}: ${show(entry.action === "deleted" ? before : after)}`;
    });
}

function show(value: unknown): string {
  if (value === null || value === undefined || value === "") return "empty";
  return typeof value === "object" ? JSON.stringify(value) : String(value);
}
