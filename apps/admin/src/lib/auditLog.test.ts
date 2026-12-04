import { describe, expect, it } from "vitest";
import {
  NO_FILTERS,
  auditFilterError,
  auditLogPath,
  describeChanges,
  entityName,
  type AuditLogEntry,
} from "./auditLog";

const entry: AuditLogEntry = {
  id: 1,
  user_id: null,
  action: "updated",
  entity_type: "store_stock",
  entity_id: 3,
  old_values: { low_stock_threshold: null, updated_at: "x" },
  new_values: { low_stock_threshold: 5, updated_at: "y" },
  created_at: "2026-12-04T10:00:00Z",
};

describe("auditLogPath (#103, A-55)", () => {
  it("sends only the filters that are set", () => {
    expect(auditLogPath(NO_FILTERS, 1)).toBe("/api/admin/audit-logs?page=1");
    expect(
      auditLogPath({ action: "deleted", from: "2026-12-01", to: "" }, 2),
    ).toBe("/api/admin/audit-logs?action=deleted&from=2026-12-01&page=2");
  });
});

describe("auditFilterError", () => {
  it("refuses an end date before the start date", () => {
    expect(
      auditFilterError({ action: "", from: "2026-12-04", to: "2026-12-01" }),
    ).toBe("The end date must be on or after the start date");
    expect(
      auditFilterError({ action: "", from: "2026-12-01", to: "2026-12-01" }),
    ).toBeUndefined();
  });
});

describe("describeChanges", () => {
  it("shows before and after for an update, without timestamps", () => {
    expect(describeChanges(entry)).toEqual(["low_stock_threshold: empty → 5"]);
  });

  it("shows the values for an added record", () => {
    expect(
      describeChanges({
        ...entry,
        action: "created",
        old_values: null,
        new_values: { name: "Volta" },
      }),
    ).toEqual(["name: Volta"]);
  });
});

describe("entityName", () => {
  it("turns a table name into words", () => {
    expect(entityName("store_stock")).toBe("Store stock");
  });
});
