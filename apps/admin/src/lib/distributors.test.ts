import { describe, expect, it } from "vitest";
import {
  distributorPlace,
  distributorStatus,
  hasErrors,
  pinError,
  registrationBody,
  trainingDateError,
  serverRegistrationErrors,
  validatePlace,
  validateRegistration,
  type Distributor,
  type RegistrationForm,
} from "./distributors";

const distributor: Distributor = {
  id: "7b2d3e4f-2222-4333-8444-555566667777",
  full_name: "Kofi Asante",
  phone: "+233241234567",
  region: { id: 1, name: "Ashanti" },
  community: "Ejisu",
  trained_on: "2026-11-20",
  status: "active",
  stock_held: 10,
  last_activity_at: null,
  created_at: "2026-12-01T09:00:00.000000Z",
};

const form: RegistrationForm = {
  fullName: " Kofi Asante ",
  phone: "024 123 4567",
  regionId: "1",
  community: " Ejisu ",
  pin: "730215",
};

describe("distributorStatus (#92)", () => {
  it("shows deactivated first, then untrained (A-04), then active", () => {
    expect(
      distributorStatus({ ...distributor, status: "deactivated" }).label,
    ).toBe("Deactivated");
    expect(distributorStatus({ ...distributor, trained_on: null })).toEqual({
      label: "Not trained",
      tone: "warning",
    });
    expect(distributorStatus(distributor).label).toBe("Active");
  });
});

describe("distributorPlace", () => {
  it("joins region and community, or says neither is set", () => {
    expect(distributorPlace(distributor)).toBe("Ashanti, Ejisu");
    expect(
      distributorPlace({ ...distributor, region: null, community: null }),
    ).toBe("No region yet");
  });
});

describe("validateRegistration (A-02)", () => {
  it("accepts a complete form", () => {
    expect(hasErrors(validateRegistration(form))).toBe(false);
  });

  it("asks for every field", () => {
    const errors = validateRegistration({
      fullName: "",
      phone: "",
      regionId: "",
      community: "",
      pin: "",
    });
    expect(errors).toEqual({
      fullName: "Enter their full name",
      phone: "Enter their phone number",
      regionId: "Choose a region",
      community: "Enter the town or village they serve",
      pin: "Enter a 6-digit PIN",
    });
  });

  it("refuses a phone that is not a Ghana number", () => {
    expect(validateRegistration({ ...form, phone: "12345" }).phone).toBe(
      "Enter a Ghana number, like 024 123 4567",
    );
  });
});

describe("pinError (A-06)", () => {
  it("needs exactly 6 digits", () => {
    expect(pinError("730215")).toBeUndefined();
    expect(pinError("7302")).toBe("Use exactly 6 digits, like 730215");
    expect(pinError("73021a")).toBe("Use exactly 6 digits, like 730215");
  });
});

describe("registrationBody", () => {
  it("trims and sends the region as a number", () => {
    expect(registrationBody(form)).toEqual({
      full_name: "Kofi Asante",
      phone: "024 123 4567",
      region_id: 1,
      community: "Ejisu",
      pin: "730215",
    });
  });
});

describe("serverRegistrationErrors", () => {
  it("puts the server's messages on the fields", () => {
    expect(
      serverRegistrationErrors({
        phone: ["This phone number already has a login."],
      }).phone,
    ).toBe("This phone number already has a login.");
  });
});

describe("validatePlace (A-07)", () => {
  it("needs a region and a community", () => {
    expect(validatePlace("", " ")).toEqual({
      regionId: "Choose a region",
      community: "Enter the town or village they serve",
    });
    expect(validatePlace("2", "Ejisu")).toEqual({
      regionId: undefined,
      community: undefined,
    });
  });
});

describe("trainingDateError (A-03)", () => {
  it("needs a day that is not in the future", () => {
    expect(trainingDateError("", "2026-12-04")).toBe(
      "Choose the day they finished training",
    );
    expect(trainingDateError("2026-12-05", "2026-12-04")).toBe(
      "Choose today or an earlier day",
    );
    expect(trainingDateError("2026-12-04", "2026-12-04")).toBeUndefined();
  });
});
