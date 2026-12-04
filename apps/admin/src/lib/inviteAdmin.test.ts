import { describe, expect, it } from "vitest";
import { serverInviteErrors, validateInviteAdmin } from "./inviteAdmin";

describe("validateInviteAdmin (#103)", () => {
  it("accepts a name and a valid email", () => {
    expect(validateInviteAdmin(" Abena Mensah ", " abena@eyecon.org ")).toEqual(
      {},
    );
  });

  it("asks for missing fields", () => {
    expect(validateInviteAdmin(" ", "")).toEqual({
      fullName: "Enter their full name",
      email: "Enter their email address",
    });
  });

  it("explains a badly formed email", () => {
    expect(validateInviteAdmin("Abena", "abena@").email).toBe(
      "Enter an email address like name@example.com",
    );
  });

  it("matches the server's 120-character name limit", () => {
    expect(validateInviteAdmin("a".repeat(121), "a@b.co").fullName).toBe(
      "Use 120 characters or fewer",
    );
  });
});

describe("serverInviteErrors (#103)", () => {
  it("puts the server's field errors on the form's fields", () => {
    expect(
      serverInviteErrors({ email: ["This email already has an account."] }),
    ).toEqual({
      email: "This email already has an account.",
      fullName: undefined,
    });
  });
});
