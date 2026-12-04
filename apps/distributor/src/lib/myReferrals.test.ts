import { describe, expect, it } from "vitest";
import { EMPTY_FOLLOW_UP, validateFollowUp } from "./myReferrals";

describe("validateFollowUp (#111, A-47)", () => {
  it("needs an outcome", () => {
    expect(validateFollowUp(EMPTY_FOLLOW_UP)).toEqual({
      outcome: "Choose how it ended",
    });
  });

  it("accepts an outcome with an optional note", () => {
    expect(validateFollowUp({ outcome: "completed", note: "" })).toEqual({});
  });

  it("matches the server's 255-character note limit", () => {
    expect(
      validateFollowUp({ outcome: "declined", note: "a".repeat(256) }).note,
    ).toBe("Use 255 characters or fewer");
  });
});
