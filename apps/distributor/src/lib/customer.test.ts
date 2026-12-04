import { describe, expect, it } from "vitest";
import {
  ageOn,
  customerSearch,
  emptyRegisterForm,
  initials,
  languageLabel,
  phoneError,
  registerBody,
  serverRegisterErrors,
  validateRegisterForm,
  visitsFrom,
  type RegisterForm,
} from "./customer";

const TODAY = "2026-12-04";
const FILLED: RegisterForm = {
  phone: "024 123 4567",
  name: "  Akosua Boateng ",
  dateOfBirth: "1968-03-14",
  sex: "female",
  language: "tw",
};

describe("ageOn (S-20)", () => {
  it("counts whole years, before and after the birthday", () => {
    expect(ageOn("1968-03-14", "2026-03-13")).toBe(57);
    expect(ageOn("1968-03-14", "2026-03-14")).toBe(58);
  });
});

describe("phoneError (D-06)", () => {
  it("accepts any written form of a Ghana mobile number", () => {
    expect(phoneError("024 123 4567")).toBeUndefined();
    expect(phoneError("+233 24 123 4567")).toBeUndefined();
  });

  it("says what is wrong", () => {
    expect(phoneError(" ")).toBe("Enter the customer's phone number");
    expect(phoneError("12345")).toBe(
      "Enter a Ghana mobile number, like 024 123 4567",
    );
  });
});

describe("validateRegisterForm (D-08)", () => {
  it("accepts complete details", () => {
    expect(validateRegisterForm(FILLED, TODAY)).toEqual({});
  });

  it("says what is missing", () => {
    expect(validateRegisterForm(emptyRegisterForm(), TODAY)).toEqual({
      phone: "Enter the customer's phone number",
      name: "Enter the customer's name",
      dateOfBirth: "Enter the date of birth",
      sex: "Choose female or male",
      language: "Choose a language",
    });
  });

  it("matches the server's date and name limits", () => {
    const errors = validateRegisterForm(
      { ...FILLED, name: "a".repeat(121), dateOfBirth: TODAY },
      TODAY,
    );
    expect(errors.name).toBe("Use 120 characters or fewer");
    expect(errors.dateOfBirth).toBe("The date of birth must be in the past");
  });
});

describe("registerBody (D-09, X-15)", () => {
  it("sends the normalised phone, trimmed name and consent", () => {
    expect(registerBody(FILLED, true)).toEqual({
      phone: "+233241234567",
      name: "Akosua Boateng",
      date_of_birth: "1968-03-14",
      sex: "female",
      language: "tw",
      consent: true,
    });
  });
});

describe("serverRegisterErrors", () => {
  it("maps the server's field names and drops the rest", () => {
    expect(
      serverRegisterErrors({
        date_of_birth: ["Not a date."],
        consent: ["Ask the customer for consent before saving."],
      }),
    ).toEqual({ dateOfBirth: "Not a date." });
  });
});

describe("visitsFrom (D-07)", () => {
  it("puts each referral on its screening, newest first", () => {
    const visits = visitsFrom({
      screenings: [
        {
          id: "a",
          started_at: "2026-12-01T09:00:00Z",
          outcome: "REFER",
          chosen_power: null,
          served_by_me: true,
        },
        {
          id: "b",
          started_at: "2026-11-01T09:00:00Z",
          outcome: "BUY",
          chosen_power: 1.5,
          served_by_me: false,
        },
      ],
      referrals: [
        {
          id: 7,
          screening_id: "a",
          status: "open",
          created_at: "2026-12-01T09:05:00Z",
          closed_at: null,
        },
      ],
    });
    expect(visits.map((visit) => visit.screening?.id)).toEqual(["a", "b"]);
    expect(visits[0].referral?.id).toBe(7);
    expect(visits[1].referral).toBeNull();
  });

  it("keeps a referral whose screening is not listed", () => {
    const visits = visitsFrom({
      screenings: [],
      referrals: [
        {
          id: 1,
          screening_id: "x",
          status: "completed",
          created_at: "2026-10-01T00:00:00Z",
          closed_at: "2026-10-09T00:00:00Z",
        },
      ],
    });
    expect(visits).toHaveLength(1);
    expect(visits[0].screening).toBeNull();
  });
});

describe("display helpers", () => {
  it("formats names and languages", () => {
    expect(initials("Akosua  Ama Boateng")).toBe("AB");
    expect(initials("Kofi")).toBe("K");
    expect(languageLabel("tw")).toBe("Twi");
    expect(languageLabel("fr")).toBe("fr");
  });
});

describe("customerSearch (D-06, X-14)", () => {
  it("lists everyone for an empty box", () => {
    expect(customerSearch("  ")).toEqual({ kind: "all" });
  });

  it("looks up a whole phone number, however it is written", () => {
    expect(customerSearch("024 123 4567")).toEqual({
      kind: "phone",
      phone: "+233241234567",
    });
    expect(customerSearch("+233 24 123 4567")).toEqual({
      kind: "phone",
      phone: "+233241234567",
    });
  });

  it("never searches part of a number", () => {
    expect(customerSearch("024 12")).toEqual({ kind: "partial_phone" });
  });

  it("searches names for anything else", () => {
    expect(customerSearch(" Akosua ")).toEqual({
      kind: "name",
      text: "Akosua",
    });
  });
});
