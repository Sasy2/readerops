import { describe, expect, it } from "vitest";
import { firstName, partOfDay } from "./greeting";

describe("partOfDay", () => {
  it("is morning before noon, afternoon before 6 pm, then evening", () => {
    expect(partOfDay(0)).toBe("morning");
    expect(partOfDay(11)).toBe("morning");
    expect(partOfDay(12)).toBe("afternoon");
    expect(partOfDay(17)).toBe("afternoon");
    expect(partOfDay(18)).toBe("evening");
  });
});

describe("firstName", () => {
  it("is the first word, ignoring extra spaces", () => {
    expect(firstName("  Ama  Mensah ")).toBe("Ama");
    expect(firstName("Kofi")).toBe("Kofi");
  });
});
