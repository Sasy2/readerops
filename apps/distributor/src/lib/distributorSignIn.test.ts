import { describe, expect, it } from "vitest";
import {
  cleanPin,
  distributorGuardDecision,
  safeDistributorNext,
  validateDistributorSignIn,
} from "./distributorSignIn";

describe("safeDistributorNext (#83, #161)", () => {
  it.each([
    ["/", "/"],
    ["/stock", "/stock"],
    ["/customers?q=024#list", "/customers?q=024#list"],
  ])("keeps the distributor page %s", (next, expected) => {
    expect(safeDistributorNext(next)).toBe(expected);
  });

  it.each([
    [null, "no next"],
    ["https://evil.example/stock", "another site"],
    ["//evil.example/stock", "protocol-relative"],
    ["/\\evil.example", "backslash trick"],
    ["/sign-in?next=/", "the sign-in page itself"],
    ["/stock/../sign-in", "a path that climbs to the sign-in page"],
  ])("sends %s (%s) to the home page", (next, reason) => {
    expect(safeDistributorNext(next), reason).toBe("/");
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

describe("distributorGuardDecision (#89)", () => {
  const distributor = {
    id: "d1",
    full_name: "Ama",
    role: "distributor" as const,
    status: "active" as const,
  };
  const admin = { ...distributor, role: "admin" as const };

  it.each([
    [null, "checking"],
    [{ status: "allowed" as const, user: distributor }, "show"],
    [{ status: "signed_out" as const }, "sign_in"],
    [{ status: "wrong_role" as const, user: admin }, "wrong_role"],
    [{ status: "deactivated" as const }, "deactivated"],
  ])("maps %o to %s", (access, decision) => {
    expect(distributorGuardDecision(access)).toBe(decision);
  });

  it.each(["offline", "error"] as const)(
    "lets a signed-in distributor in when the server answers %s (D-36: works offline)",
    (status) => {
      expect(distributorGuardDecision({ status })).toBe("show");
    },
  );
});
