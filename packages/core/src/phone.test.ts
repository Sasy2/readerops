import { describe, expect, it } from "vitest";
import {
  formatGhanaPhone,
  normalizeGhanaPhone,
  phoneFromLoginEmail,
  phoneLoginEmail,
} from "./phone";

describe("normalizeGhanaPhone", () => {
  it.each([
    ["0241234567", "+233241234567"],
    ["024 123 4567", "+233241234567"],
    ["024-123-4567", "+233241234567"],
    ["+233 24 123 4567", "+233241234567"],
    ["233241234567", "+233241234567"],
    ["(055) 123 4567", "+233551234567"],
    // Unicode spaces, matching the server's GhanaPhone (#154): no-break, thin, BOM, next
    // line (U+0085) and Mongolian vowel separator (U+180E).
    ["024 123 4567", "+233241234567"],
    ["024 123 4567", "+233241234567"],
    ["﻿0241234567", "+233241234567"],
    ["024\u0085123\u00854567", "+233241234567"],
    ["024\u180e123\u180e4567", "+233241234567"],
  ])("accepts %j", (input, expected) => {
    expect(normalizeGhanaPhone(input)).toBe(expected);
  });

  it.each([
    ["", "empty"],
    ["024123456", "too short"],
    ["02412345678", "too long"],
    ["0041234567", "national number starting with 0"],
    ["+44 7700 900123", "another country"],
    ["024 ABC 4567", "letters"],
  ])("rejects %s (%s)", (input) => {
    expect(normalizeGhanaPhone(input)).toBeNull();
  });
});

describe("phoneLoginEmail", () => {
  it("builds the internal login on the reserved .invalid domain", () => {
    expect(phoneLoginEmail("+233241234567")).toBe(
      "233241234567@phone.readerops.invalid",
    );
  });
});

describe("phoneFromLoginEmail", () => {
  it("reads the phone back from a distributor's login", () => {
    expect(phoneFromLoginEmail(phoneLoginEmail("+233241234567"))).toBe(
      "+233241234567",
    );
  });

  it("is null for any other login", () => {
    expect(phoneFromLoginEmail("esi@example.test")).toBeNull();
    expect(phoneFromLoginEmail("233241234567@example.test")).toBeNull();
    expect(phoneFromLoginEmail(undefined)).toBeNull();
  });
});

describe("formatGhanaPhone", () => {
  it("writes E.164 the way people say it", () => {
    expect(formatGhanaPhone("+233241234567")).toBe("024 123 4567");
  });
});
