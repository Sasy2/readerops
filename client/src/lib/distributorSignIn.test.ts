import { describe, expect, it } from "vitest";
import {
  cleanPin,
  safeDistributorNext,
  validateDistributorSignIn,
} from "./distributorSignIn";

describe("safeDistributorNext (#83)", () => {
  it.each([
    ["/app", "/app"],
    ["/app/stock", "/app/stock"],
    ["/app/customers?q=024#list", "/app/customers?q=024#list"],
  ])("keeps the distributor page %s", (next, expected) => {
    expect(safeDistributorNext(next)).toBe(expected);
  });

  it.each([
    [null, "no next"],
    ["https://evil.example/app", "another site"],
    ["//evil.example/app", "protocol-relative"],
    ["/\\evil.example", "backslash trick"],
    ["/admin", "the admin side"],
    ["/apple", "a path that only starts with app"],
    ["/app/sign-in?next=/app", "the sign-in page itself"],
    ["/app/../admin", "a path that climbs out of /app"],
  ])("sends %s (%s) to /app", (next, reason) => {
    expect(safeDistributorNext(next), reason).toBe("/app");
  });
});

describe("validateDistributorSignIn (#83)", () => {
  it.each(["024 123 4567", "+233 24 123 4567", "0241234567"])(
    "accepts the phone %s with a 6-digit PIN",
    (phone) => {
      expect(validateDistributorSignIn(phone, "123456")).toEqual({});
    },
  );

  it("asks for missing fields", () => {
    expect(validateDistributorSignIn(" ", "")).toEqual({
      phone: "Enter your phone number",
      pin: "Enter your PIN",
    });
  });

  it("explains a number that is not a Ghana phone", () => {
    expect(validateDistributorSignIn("12345", "123456").phone).toBe(
      "Enter a Ghana phone number like 024 123 4567",
    );
  });

  it.each(["12345", "1234567", "12a456"])("refuses the PIN %s", (pin) => {
    expect(validateDistributorSignIn("024 123 4567", pin).pin).toBe(
      "Your PIN is 6 numbers",
    );
  });
});

describe("cleanPin (#83)", () => {
  it("keeps only the first 6 digits", () => {
    expect(cleanPin("12 34-5678")).toBe("123456");
  });
});
