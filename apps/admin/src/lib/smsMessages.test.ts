import { describe, expect, it } from "vitest";
import {
  NO_SMS_FILTERS,
  smsQuery,
  smsRecipient,
  smsStatus,
  type SmsMessage,
} from "./smsMessages";

const message: SmsMessage = {
  id: "9b2c",
  template: "receipt",
  recipient_type: "customer",
  recipient_id: "42",
  status: "sent",
  driver: "log",
  sent_at: "2026-12-04T10:00:00Z",
  created_at: "2026-12-04T10:00:00Z",
};

describe("smsQuery", () => {
  it("sends only the page when nothing is filtered", () => {
    expect(smsQuery(NO_SMS_FILTERS, 1)).toBe("page=1");
  });

  it("adds the status and template when chosen", () => {
    expect(smsQuery({ status: "failed", template: "receipt" }, 2)).toBe(
      "page=2&status=failed&template=receipt",
    );
  });
});

describe("smsStatus", () => {
  it("names each status in plain words", () => {
    expect(smsStatus("pending")).toEqual({
      label: "Waiting to send",
      tone: "warning",
    });
    expect(smsStatus("failed").tone).toBe("danger");
  });
});

describe("smsRecipient", () => {
  const names = new Map([["d-1", "Kofi Asante"]]);

  it("names a customer by their ReaderOps number, never a phone", () => {
    expect(smsRecipient(message, names)).toBe("Customer 42");
  });

  it("names a known distributor, and falls back when unknown", () => {
    const toDistributor = {
      ...message,
      recipient_type: "distributor" as const,
    };
    expect(smsRecipient({ ...toDistributor, recipient_id: "d-1" }, names)).toBe(
      "Kofi Asante",
    );
    expect(smsRecipient({ ...toDistributor, recipient_id: "d-9" }, names)).toBe(
      "A distributor",
    );
  });
});
