/**
 * Customers (#105, D-06 to D-10, D-40): the server's shapes, the registration form's rules and
 * the words the Customers page shows, kept out of the components so they can be tested.
 * Limits match the server (docs/api.md > Customers).
 */

import { apiRequest } from "@readerops/core/api";
import { normalizeGhanaPhone } from "@readerops/core/phone";
import type { Outcome, Sex } from "@/screening/types";

/**
 * A customer as the server returns them. `name` and `consented_at` are only sent to the
 * distributor who registered them (X-01); `name` is null after a data deletion (C-09).
 */
export type Customer = {
  id: number;
  /** Only in the list of my customers (GET /api/distributor/customers). */
  last_screened_at?: string | null;
  registered_by_me: boolean;
  name?: string | null;
  date_of_birth: string;
  sex: Sex;
  language: string;
  consented_at?: string;
};

export type ReferralStatus = "open" | "completed" | "declined" | "unreachable";

export type HistoryScreening = {
  id: string;
  started_at: string;
  /** Null only for a screening stored before server scoring. */
  outcome: Exclude<Outcome, "INCOMPLETE"> | null;
  chosen_power: number | null;
  served_by_me: boolean;
};

export type HistoryReferral = {
  id: number;
  screening_id: string;
  status: ReferralStatus;
  created_at: string;
  closed_at: string | null;
};

export type CustomerHistory = {
  screenings: HistoryScreening[];
  referrals: HistoryReferral[];
};

/**
 * The languages a customer can choose. Provisional: which languages Eyecon supports is still
 * open (Q-31), so keep this the one place to change them. Codes are ISO 639.
 */
export const LANGUAGES = [
  { code: "en", label: "English" },
  { code: "tw", label: "Twi" },
  { code: "ee", label: "Ewe" },
  { code: "gaa", label: "Ga" },
  { code: "dag", label: "Dagbani" },
  { code: "ha", label: "Hausa" },
] as const;

/** "tw" → "Twi"; an unknown code is shown as sent. */
export function languageLabel(code: string): string {
  return LANGUAGES.find((language) => language.code === code)?.label ?? code;
}

export function sexLabel(sex: Sex): string {
  return sex === "female" ? "Female" : "Male";
}

/** Whole years between a YYYY-MM-DD birth date and `today` (YYYY-MM-DD). */
export function ageOn(dateOfBirth: string, today: string): number {
  const years = Number(today.slice(0, 4)) - Number(dateOfBirth.slice(0, 4));
  // MM-DD compares as text: not yet had this year's birthday.
  return today.slice(5) < dateOfBirth.slice(5) ? years - 1 : years;
}

/** Up to two initials for the customer card: "Akosua Boateng" → "AB". */
export function initials(name: string): string {
  const words = name.trim().split(/\s+/).filter(Boolean);
  const letters =
    words.length > 1 ? [words[0], words[words.length - 1]] : words;
  return letters.map((word) => word[0].toUpperCase()).join("");
}

/**
 * What the customer search box holds. A whole phone number is looked up with POST (never in a
 * URL, X-14, and it also finds customers other distributors registered, D-40); part of a number
 * cannot be searched, because the phone is stored encrypted; anything else searches names.
 */
export type CustomerSearch =
  | { kind: "all" }
  | { kind: "name"; text: string }
  | { kind: "phone"; phone: string }
  | { kind: "partial_phone" };

export function customerSearch(query: string): CustomerSearch {
  const text = query.trim();
  if (!text) return { kind: "all" };
  // Only the characters people type in a phone number, and at least one digit.
  if (/^[\d\s+\-().]+$/.test(text) && /\d/.test(text)) {
    const phone = normalizeGhanaPhone(text);
    return phone ? { kind: "phone", phone } : { kind: "partial_phone" };
  }
  return { kind: "name", text };
}

/** Why the phone typed in the search or the form cannot be used, or undefined when it can. */
export function phoneError(phone: string): string | undefined {
  if (!phone.trim()) return "Enter the customer's phone number";
  if (!normalizeGhanaPhone(phone))
    return "Enter a Ghana mobile number, like 024 123 4567";
  return undefined;
}

/**
 * POST /api/distributor/customers/lookup (D-06, D-40). The phone goes in the body, never the URL
 * (X-14). Throws ApiError `not_found` when nobody has this phone.
 */
export async function lookupCustomer(phone: string): Promise<Customer> {
  const { data } = await apiRequest<{ data: Customer }>(
    "/api/distributor/customers/lookup",
    { method: "POST", body: { phone: normalizeGhanaPhone(phone) ?? phone } },
  );
  return data;
}

const MAX_NAME = 120;

export type RegisterForm = {
  phone: string;
  name: string;
  dateOfBirth: string;
  sex: Sex | "";
  language: string;
};
export type RegisterErrors = Partial<Record<keyof RegisterForm, string>>;

export function emptyRegisterForm(phone = ""): RegisterForm {
  return { phone, name: "", dateOfBirth: "", sex: "", language: "" };
}

/** Checks the details before the consent step. Empty when they can be saved. */
export function validateRegisterForm(
  form: RegisterForm,
  today: string,
): RegisterErrors {
  const errors: RegisterErrors = {};
  const phone = phoneError(form.phone);
  if (phone) errors.phone = phone;
  if (!form.name.trim()) errors.name = "Enter the customer's name";
  else if (form.name.trim().length > MAX_NAME)
    errors.name = "Use 120 characters or fewer";
  // S-20: the date of birth, not only the age. YYYY-MM-DD compares as text.
  if (!form.dateOfBirth) errors.dateOfBirth = "Enter the date of birth";
  else if (form.dateOfBirth >= today)
    errors.dateOfBirth = "The date of birth must be in the past";
  else if (form.dateOfBirth <= "1900-01-01")
    errors.dateOfBirth = "Check the year";
  if (!form.sex) errors.sex = "Choose female or male";
  if (!form.language) errors.language = "Choose a language";
  return errors;
}

/**
 * Body of POST /api/distributor/customers. D-09, X-15: `consent` is typed as the literal `true`,
 * so a body without the customer's consent cannot be built. The server records when and by whom.
 */
export function registerBody(form: RegisterForm, consent: true) {
  return {
    phone: normalizeGhanaPhone(form.phone) ?? form.phone,
    name: form.name.trim(),
    date_of_birth: form.dateOfBirth,
    sex: form.sex,
    language: form.language,
    consent,
  };
}

/** The server's 422 field errors on the form (a consent error is handled by the consent step). */
export function serverRegisterErrors(
  details: Record<string, string[]> | null,
): RegisterErrors {
  const errors: RegisterErrors = {
    phone: details?.phone?.[0],
    name: details?.name?.[0],
    dateOfBirth: details?.date_of_birth?.[0],
    sex: details?.sex?.[0],
    language: details?.language?.[0],
  };
  return Object.fromEntries(
    Object.entries(errors).filter(([, message]) => message),
  );
}

/** One visit in the history: a screening with the referral it raised, if any. */
export type Visit = {
  screening: HistoryScreening | null;
  referral: HistoryReferral | null;
  date: string;
};

/**
 * D-07: screenings and referrals as one list, newest first. A referral sits on the screening that
 * raised it, so the distributor reads one row per visit instead of matching two lists.
 */
export function visitsFrom(history: CustomerHistory): Visit[] {
  const referralFor = new Map(
    history.referrals.map((referral) => [referral.screening_id, referral]),
  );
  const visits: Visit[] = history.screenings.map((screening) => ({
    screening,
    referral: referralFor.get(screening.id) ?? null,
    date: screening.started_at,
  }));
  const screened = new Set(history.screenings.map(({ id }) => id));
  for (const referral of history.referrals) {
    if (!screened.has(referral.screening_id)) {
      visits.push({ screening: null, referral, date: referral.created_at });
    }
  }
  return visits.sort((a, b) => b.date.localeCompare(a.date));
}

/** S-75: a referral shows how it ended, never a diagnosis. */
export const REFERRAL_STATUS: Record<
  ReferralStatus,
  { label: string; tone: "warning" | "success" | "neutral" }
> = {
  open: { label: "Referral open", tone: "warning" },
  completed: { label: "Referral done", tone: "success" },
  declined: { label: "Referral declined", tone: "neutral" },
  unreachable: { label: "Could not reach", tone: "neutral" },
};
