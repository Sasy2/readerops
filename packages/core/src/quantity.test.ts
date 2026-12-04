import { describe, expect, it } from "vitest";
import { quantityError } from "./quantity";

describe("quantityError", () => {
  it("accepts a whole number in range", () => {
    expect(quantityError(" 20 ", 100)).toBeUndefined();
  });

  it("explains each kind of mistake", () => {
    expect(quantityError("", 100)).toBe("Enter the number of pairs");
    expect(quantityError("2.5", 100)).toBe("Use a whole number, like 20");
    expect(quantityError("-3", 100)).toBe("Use a whole number, like 20");
    expect(quantityError("0", 100)).toBe("Enter at least 1");
    expect(quantityError("1000", 100)).toBe("Enter 100 or fewer");
  });

  it("allows zero when the minimum is zero", () => {
    expect(quantityError("0", 100, 0)).toBeUndefined();
  });
});
