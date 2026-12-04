import { describe, expect, it } from "vitest";
import { pairs, paidSoFar, type UnpaidCharge } from "./myCredit";

const charge: UnpaidCharge = {
  allocation_id: 12,
  quantity: 4,
  amount_pesewas: 10000,
  remaining_pesewas: 9000,
  due_on: "2027-01-10",
  overdue: false,
};

describe("paidSoFar (#228, D-42)", () => {
  it("is what the delivery cost minus what is left", () => {
    expect(paidSoFar(charge)).toBe(1000);
    expect(paidSoFar({ ...charge, remaining_pesewas: 10000 })).toBe(0);
  });
});

describe("pairs", () => {
  it("says pair or pairs", () => {
    expect(pairs(1)).toBe("1 pair");
    expect(pairs(4)).toBe("4 pairs");
  });
});
