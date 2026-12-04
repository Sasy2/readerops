/**
 * Distributors (#92, A-01, A-02, A-07): the shapes the API returns and the form rules, kept out
 * of the components so they can be tested. Shapes follow docs/api.md > Distributors.
 */

import type { BadgeTone } from "@readerops/ui/Badge";
import { normalizeGhanaPhone } from "@readerops/core/phone";

/** DistributorResource. */
export type Distributor = {
  id: string;
  full_name: string;
  /** E.164. Null for a distributor who signs in with an email instead. */
  phone: string | null;
  region: { id: number; name: string } | null;
  community: string | null;
  /** A-03: YYYY-MM-DD, null until an admin records their training. */
  trained_on: string | null;
  status: "active" | "deactivated";
  /** Pairs held across every lens power. */
  stock_held: number;
  last_activity_at: string | null;
  created_at: string;
};

/** A-22: one lens power a distributor holds (GET /api/admin/distributors/{id}/stock). */
export type HeldStock = { lens_power: number; quantity: number };

/**
 * The one status an admin needs to see first. Deactivated wins; an active distributor who is
 * not trained yet cannot screen (A-04), so that is called out too.
 */
export function distributorStatus(distributor: Distributor): {
  label: string;
  tone: BadgeTone;
} {
  if (distributor.status === "deactivated") {
    return { label: "Deactivated", tone: "neutral" };
  }
  if (!distributor.trained_on) return { label: "Not trained", tone: "warning" };
  return { label: "Active", tone: "success" };
}

/** "Ashanti, Ejisu", or what is missing for someone registered before regions existed. */
export function distributorPlace(distributor: Distributor): string {
  const parts = [distributor.region?.name, distributor.community].filter(
    Boolean,
  );
  return parts.length ? parts.join(", ") : "No region yet";
}

/** The register form as typed. `regionId` is "" until one is chosen. */
export type RegistrationForm = {
  fullName: string;
  phone: string;
  regionId: string;
  community: string;
  pin: string;
};

export type RegistrationErrors = Partial<
  Record<keyof RegistrationForm, string>
>;

/** Same limits as the server (StoreDistributorRequest). */
const MAX_NAME = 120;
const MAX_COMMUNITY = 120;

/** A-06: a PIN is exactly 6 digits, the same rule the PIN reset uses. */
export function pinError(pin: string): string | undefined {
  if (!pin.trim()) return "Enter a 6-digit PIN";
  if (!/^\d{6}$/.test(pin.trim())) return "Use exactly 6 digits, like 730215";
  return undefined;
}

/** A-03: the training day is required and cannot be in the future. ISO dates compare as text. */
export function trainingDateError(
  date: string,
  today: string,
): string | undefined {
  if (!date) return "Choose the day they finished training";
  if (date > today) return "Choose today or an earlier day";
  return undefined;
}

/** Checks the register form before anything is sent. Empty when every field is fine. */
export function validateRegistration(
  form: RegistrationForm,
): RegistrationErrors {
  const errors: RegistrationErrors = {};
  const name = form.fullName.trim();
  const community = form.community.trim();

  if (!name) errors.fullName = "Enter their full name";
  else if (name.length > MAX_NAME)
    errors.fullName = "Use 120 characters or fewer";

  if (!form.phone.trim()) errors.phone = "Enter their phone number";
  else if (!normalizeGhanaPhone(form.phone)) {
    errors.phone = "Enter a Ghana number, like 024 123 4567";
  }

  if (!form.regionId) errors.regionId = "Choose a region";

  if (!community) errors.community = "Enter the town or village they serve";
  else if (community.length > MAX_COMMUNITY) {
    errors.community = "Use 120 characters or fewer";
  }

  const pin = pinError(form.pin);
  if (pin) errors.pin = pin;
  return errors;
}

/** True when any field has an error. */
export function hasErrors(errors: Record<string, string | undefined>): boolean {
  return Object.values(errors).some(Boolean);
}

/** Body of POST /api/admin/distributors, for a phone + PIN login (A-02). */
export function registrationBody(form: RegistrationForm) {
  return {
    full_name: form.fullName.trim(),
    phone: form.phone.trim(),
    region_id: Number(form.regionId),
    community: form.community.trim(),
    pin: form.pin.trim(),
  };
}

/** The server's 422 field errors, e.g. "This phone number already has a login." on the phone. */
export function serverRegistrationErrors(
  details: Record<string, string[]> | null,
): RegistrationErrors {
  return {
    fullName: details?.full_name?.[0],
    phone: details?.phone?.[0],
    regionId: details?.region_id?.[0],
    community: details?.community?.[0],
    pin: details?.pin?.[0],
  };
}

/** Checks the change-region form (A-07): both fields are needed. */
export function validatePlace(
  regionId: string,
  community: string,
): Pick<RegistrationErrors, "regionId" | "community"> {
  return {
    regionId: regionId ? undefined : "Choose a region",
    community: !community.trim()
      ? "Enter the town or village they serve"
      : community.trim().length > MAX_COMMUNITY
        ? "Use 120 characters or fewer"
        : undefined,
  };
}
