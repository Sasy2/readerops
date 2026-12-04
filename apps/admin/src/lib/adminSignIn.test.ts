import { describe, expect, it } from "vitest";
import { safeAdminNext, validateAdminSignIn } from "./adminSignIn";

describe("safeAdminNext (#82, #161)", () => {
  it.each([
    ["/", "/"],
    ["/stock", "/stock"],
    ["/distributors?page=2#top", "/distributors?page=2#top"],
  ])("keeps the admin page %s", (next, expected) => {
    expect(safeAdminNext(next)).toBe(expected);
  });

  it.each([
    [null, "no next"],
    ["", "empty"],
    ["https://evil.example/stock", "another site"],
    ["//evil.example/stock", "protocol-relative"],
    ["/\\evil.example", "backslash trick"],
    ["javascript:alert(1)", "script URL"],
    ["/sign-in?next=/", "the sign-in page itself"],
    ["/stock/../sign-in", "a path that climbs to the sign-in page"],
  ])("sends %s (%s) to the dashboard", (next, reason) => {
    expect(safeAdminNext(next), reason).toBe("/");
  });
});

describe("validateAdminSignIn (#82)", () => {
  it("accepts a valid email and any password", () => {
    expect(validateAdminSignIn(" abena@example.org ", "x")).toEqual({});
  });

  it("asks for missing fields", () => {
    expect(validateAdminSignIn("", "")).toEqual({
      email: "Enter your email address",
      password: "Enter your password",
    });
  });

  it("explains a badly formed email", () => {
    expect(validateAdminSignIn("abena@", "secret").email).toBe(
      "Enter an email address like name@example.com",
    );
  });
});
