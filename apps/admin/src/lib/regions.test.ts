import { describe, expect, it } from "vitest";
import { regionBody, serverRegionErrors, validateRegion } from "./regions";

describe("validateRegion (#94, A-01)", () => {
  it("accepts a name with or without a description", () => {
    expect(validateRegion(" Ashanti ", "")).toEqual({});
  });

  it("asks for a name", () => {
    expect(validateRegion("  ", "Kumasi").name).toBe("Enter the region's name");
  });

  it("matches the server's length limits", () => {
    expect(validateRegion("a".repeat(121), "").name).toBe(
      "Use 120 characters or fewer",
    );
    expect(validateRegion("Volta", "a".repeat(1001)).description).toBe(
      "Use 1,000 characters or fewer",
    );
  });
});

describe("regionBody", () => {
  it("trims, and sends a blank description as null", () => {
    expect(regionBody(" Volta ", "  ")).toEqual({
      name: "Volta",
      description: null,
    });
  });
});

describe("serverRegionErrors", () => {
  it("puts the server's messages on the fields", () => {
    expect(
      serverRegionErrors({ name: ["The name has already been taken."] }),
    ).toEqual({
      name: "The name has already been taken.",
      description: undefined,
    });
  });
});
