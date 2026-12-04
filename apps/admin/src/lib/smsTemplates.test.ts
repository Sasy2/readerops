import { describe, expect, it } from "vitest";
import { placeholdersIn, smsBodyError, templateName } from "./smsTemplates";

describe("placeholdersIn (#103, A-57)", () => {
  it("lists each placeholder once, in order", () => {
    expect(placeholdersIn("{a} paid {amount} to {a}")).toEqual(["a", "amount"]);
  });
});

describe("smsBodyError", () => {
  const allowed = ["distributor_name", "amount", "date"];

  it("accepts a text using its own placeholders", () => {
    expect(
      smsBodyError("Paid GHS {amount} to {distributor_name}", allowed),
    ).toBe(undefined);
  });

  it("asks for text", () => {
    expect(smsBodyError("  ", allowed)).toBe("Enter the message text");
  });

  it("refuses a text longer than two SMS parts", () => {
    expect(smsBodyError("a".repeat(307), allowed)).toBe(
      "Use 306 characters or fewer",
    );
  });

  it("names an unknown placeholder and the allowed ones, like the server", () => {
    expect(smsBodyError("Hi {name}", allowed)).toBe(
      "Unknown placeholder {name}. Use only: {distributor_name}, {amount}, {date}.",
    );
    expect(smsBodyError("Hi {name}", [])).toBe(
      "Unknown placeholder {name}. This template has no placeholders.",
    );
  });
});

describe("templateName", () => {
  it("uses a plain name, or words for an unknown key", () => {
    expect(templateName("second_pair_offer")).toBe("Second pair offer");
    expect(templateName("new_thing")).toBe("New thing");
  });
});
