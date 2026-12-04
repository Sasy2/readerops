import { describe, expect, it } from "vitest";
import { checkpointFor, type Checkpoint } from "./checkpoint";
import { newRecord } from "./flow";
import { DEFAULT_PROTOCOL } from "./protocol";

const STEPS = 9;
const record = {
  ...newRecord(DEFAULT_PROTOCOL),
  customer: {
    id: 42,
    name: "Akosua",
    dateOfBirth: "1968-03-14",
    sex: "female" as const,
  },
};
const saved = (overrides: Partial<Checkpoint> = {}) =>
  JSON.stringify({
    customerId: 42,
    stepIndex: 4,
    record,
    calibration: null,
    ...overrides,
  });

describe("checkpointFor (a reload carries on)", () => {
  it("resumes the same customer's screening at its step", () => {
    expect(checkpointFor(saved(), 42, STEPS)?.stepIndex).toBe(4);
  });

  it("resumes a customer typed in offline, who has no id", () => {
    expect(
      checkpointFor(saved({ customerId: null }), null, STEPS),
    ).not.toBeNull();
  });

  it("starts afresh for another customer", () => {
    expect(checkpointFor(saved(), 7, STEPS)).toBeNull();
    expect(checkpointFor(saved(), null, STEPS)).toBeNull();
  });

  it("starts afresh when there is nothing worth resuming or it is unreadable", () => {
    expect(checkpointFor(null, 42, STEPS)).toBeNull();
    expect(checkpointFor(saved({ stepIndex: 0 }), 42, STEPS)).toBeNull();
    expect(checkpointFor(saved({ stepIndex: 9 }), 42, STEPS)).toBeNull();
    expect(checkpointFor("{not json", 42, STEPS)).toBeNull();
  });
});
