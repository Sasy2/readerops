import { describe, expect, it } from "vitest";
import { idFromParam } from "./idParam";
import { screeningPath } from "./selectedCustomer";

describe("idFromParam (/test?customer=42, /stock?delivery=3)", () => {
  it("reads a whole-number id", () => {
    expect(idFromParam("42")).toBe(42);
  });

  it("ignores anything else, so a bad link opens the customer search", () => {
    expect(idFromParam(null)).toBeNull();
    expect(idFromParam("")).toBeNull();
    expect(idFromParam("4.2")).toBeNull();
    expect(idFromParam("42abc")).toBeNull();
    expect(idFromParam("../1")).toBeNull();
  });

  it("builds the link it reads", () => {
    expect(idFromParam(screeningPath(7).split("=")[1])).toBe(7);
  });
});
