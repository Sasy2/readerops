import { describe, expect, it } from "vitest";
import { safeAdminNext, validateAdminSignIn } from "./adminSignIn";

describe("safeAdminNext (#82)", () => {
  it.each([
    ["/admin", "/admin"],
    ["/admin/stock", "/admin/stock"],
    ["/admin/distributors?page=2#top", "/admin/distributors?page=2#top"],
  ])("keeps the admin page %s", (next, expected) => {
    expect(safeAdminNext(next)).toBe(expected);
  });

  it.each([
    [null, "no next"],
    ["", "empty"],
    ["https://evil.example/admin", "another site"],
    ["//evil.example/admin", "protocol-relative"],
    ["/\\evil.example", "backslash trick"],
    ["javascript:alert(1)", "script URL"],
    ["/app", "the distributor app"],
    ["/administrator", "a path that only starts with admin"],
    ["/admin/sign-in?next=/admin", "the sign-in page itself"],
    ["/admin/../app", "a path that climbs out of /admin"],
  ])("sends %s (%s) to the dashboard", (next, reason) => {
    expect(safeAdminNext(next), reason).toBe("/admin");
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
