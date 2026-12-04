import { describe, expect, it } from "vitest";
import { DEFAULT_PROTOCOL } from "./protocol";
import { newRecord } from "./flow";
import { canSend, differsFromPhone, screeningBody } from "./submission";
import type { ScreeningRecord } from "./types";

const record: ScreeningRecord = {
  ...newRecord(DEFAULT_PROTOCOL),
  id: "0b6f2c1e-0000-4000-8000-000000000001",
  idempotencyKey: "9d2c2c1e-0000-4000-8000-000000000002",
  customer: { id: 42, name: "Ama", dateOfBirth: "1970-01-01", sex: "female" },
  startedAt: "2026-12-06T10:00:00.000Z",
  endedAt: "2026-12-06T10:03:00.000Z",
  symbols: [
    {
      sequence: 1,
      phase: "distance",
      levelIndex: null,
      n: "6/9",
      logMAR: 0.18,
      eye: "both",
      pinhole: false,
      shown: "up",
      answered: "up",
      responseMs: 1200,
      strokeDevicePx: 9,
      timestamp: "2026-12-06T10:01:00.000Z",
    },
    {
      sequence: 2,
      phase: "near",
      levelIndex: 10,
      n: "N8",
      logMAR: 0.4,
      shown: "left",
      answered: null,
      responseMs: 2000,
      strokeDevicePx: 4,
      timestamp: "2026-12-06T10:02:00.000Z",
    },
  ],
  provisional: { outcome: "BUY", reason: "fit_confirmed" },
};

describe("screeningBody (#106, S-93)", () => {
  const body = screeningBody(
    record as ScreeningRecord & { customer: { id: number } },
  );

  it("sends the customer as customer_id and unknown light as null", () => {
    expect(body.customer_id).toBe(42);
    expect(body.ambient_lux).toBeNull();
    expect(body).not.toHaveProperty("customer");
  });

  it("sends a distance symbol with no ladder level (S-36)", () => {
    expect(body.symbols[0]).toMatchObject({
      phase: "distance",
      level_index: null,
      logmar: 0.18,
      shown_at: "2026-12-06T10:01:00.000Z",
    });
  });

  it("sends every symbol key, null when the phone left it out", () => {
    expect(body.symbols[1]).toMatchObject({
      level_index: 10,
      eye: null,
      pinhole: null,
      lens_power: null,
      answered: null,
    });
  });

  it("never sends a correctness value (S-69)", () => {
    expect(JSON.stringify(body)).not.toMatch(/correct/);
  });
});

describe("canSend", () => {
  it("needs a customer the server knows", () => {
    expect(canSend(record)).toBe(true);
    expect(
      canSend({ ...record, customer: { ...record.customer, id: undefined } }),
    ).toBe(false);
  });
});

describe("differsFromPhone (S-73)", () => {
  it("compares the outcome", () => {
    expect(
      differsFromPhone(record, { outcome: "BUY", reason: "fit_confirmed" }),
    ).toBe(false);
    expect(
      differsFromPhone(record, { outcome: "REFER", reason: "distance_va" }),
    ).toBe(true);
  });
});
