import { describe, expect, it } from "vitest";
import { adminStatus, type Admin } from "./admins";
import {
  NO_FILTERS,
  auditQuery,
  describeChanges,
  filterErrors,
  humanize,
  type AuditEntry,
} from "./auditLog";
import { lengthNote, templateError, templateTitle } from "./smsTemplates";

describe("adminStatus (#103, A-52)", () => {
  it("shows invited until they sign in", () => {
    const admin = { status: "invited" } as Admin;
    expect(adminStatus(admin).label).toBe("Invited");
    expect(adminStatus({ ...admin, status: "active" }).label).toBe("Active");
  });
});

const entry: AuditEntry = {
  id: 42,
  user_id: "e6253f9f",
  action: "updated",
  entity_type: "regions",
  entity_id: "7",
  old_values: { name: "Kumasi", description: null },
  new_values: { name: "Kumasi North", description: "North side" },
  created_at: "2026-12-02T09:15:00Z",
};

describe("audit log (A-55)", () => {
  it("leaves empty filters out of the query", () => {
    expect(auditQuery(NO_FILTERS, 1)).toBe("page=1");
    expect(
      auditQuery(
        { userId: "u1", action: "updated", from: "2026-12-01", to: "" },
        2,
      ),
    ).toBe("page=2&user_id=u1&action=updated&from=2026-12-01");
  });

  it("refuses an end day before the start day", () => {
    expect(
      filterErrors({ ...NO_FILTERS, from: "2026-12-02", to: "2026-12-01" }).to,
    ).toBe("Choose a day on or after the first one");
    expect(
      filterErrors({ ...NO_FILTERS, from: "2026-12-02", to: "2026-12-02" }),
    ).toEqual({});
  });

  it("describes each changed field", () => {
    expect(describeChanges(entry)).toEqual([
      "Name: Kumasi → Kumasi North",
      "Description: empty → North side",
    ]);
    expect(
      describeChanges({
        ...entry,
        action: "created",
        old_values: null,
        new_values: { name: "Volta" },
      }),
    ).toEqual(["Name: Volta"]);
    expect(
      describeChanges({
        ...entry,
        action: "deleted",
        old_values: { name: "Volta" },
        new_values: null,
      }),
    ).toEqual(["Name: Volta"]);
  });

  it("humanizes table and field names", () => {
    expect(humanize("price_settings")).toBe("Price settings");
  });
});

describe("SMS templates (A-57)", () => {
  const placeholders = ["distributor_name", "amount", "date"];

  it("names each template", () => {
    expect(templateTitle("repayment_receipt").title).toBe("Repayment receipt");
  });

  it("counts characters and SMS parts", () => {
    expect(lengthNote("a".repeat(160))).toBe("160 of 306 characters, 1 SMS");
    expect(lengthNote("a".repeat(161))).toBe("161 of 306 characters, 2 SMS");
  });

  it("matches the server's rules", () => {
    expect(templateError(" ", placeholders)).toBe("Write the message");
    expect(templateError("a".repeat(307), placeholders)).toBe(
      "Use 306 characters or fewer (two SMS)",
    );
    expect(templateError("Hi {name}", placeholders)).toBe(
      "This message cannot use {name}",
    );
    expect(
      templateError("Paid GHS {amount} on {date}", placeholders),
    ).toBeUndefined();
  });
});
