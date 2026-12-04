import { describe, expect, it } from "vitest";
import { customerIdFrom, screeningPath } from "./selectedCustomer";

describe("customerIdFrom (/test?customer=42)", () => {
  it("reads a whole-number id", () => {
    expect(customerIdFrom("42")).toBe(42);
  });

  it("ignores anything else, so a bad link opens the customer search", () => {
    expect(customerIdFrom(null)).toBeNull();
    expect(customerIdFrom("")).toBeNull();
    expect(customerIdFrom("4.2")).toBeNull();
    expect(customerIdFrom("42abc")).toBeNull();
    expect(customerIdFrom("../1")).toBeNull();
  });

  it("builds the link it reads", () => {
    expect(customerIdFrom(screeningPath(7).split("=")[1])).toBe(7);
  });
});
