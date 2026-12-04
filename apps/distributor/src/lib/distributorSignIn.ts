/** Rules for the distributor sign-in form (#83), kept out of the component so they can be tested. */

import { normalizeGhanaPhone } from "@readerops/core/phone";
import type { RoleAccess } from "@readerops/core/roleAccess";
import { safeNext } from "@readerops/core/safeNext";

export const DISTRIBUTOR_HOME = "/";
export const DISTRIBUTOR_SIGN_IN_PATH = "/sign-in";

/** A PIN is exactly 6 digits: Supabase passwords are at least 6 characters (docs/auth.md). */
const PIN_PATTERN = /^\d{6}$/;

/**
 * Where to go after signing in: the `next` page the distributor guard (#89) sent along, but
 * only if it is a page on this site (see safeNext), otherwise the home page.
 */
export function safeDistributorNext(next: string | null | undefined): string {
  return safeNext(next, DISTRIBUTOR_HOME);
}

export type DistributorSignInErrors = { phone?: string; pin?: string };

/**
 * Checks the fields before anything is sent. Empty when both are fine.
 * The phone must be a Ghana number in any common form (024 123 4567, +233 24 123 4567).
 */
export function validateDistributorSignIn(
  phone: string,
  pin: string,
): DistributorSignInErrors {
  const errors: DistributorSignInErrors = {};

  if (!phone.trim()) errors.phone = "Enter your phone number";
  else if (!normalizeGhanaPhone(phone)) {
    errors.phone = "Enter a Ghana phone number like 024 123 4567";
  }

  if (!pin) errors.pin = "Enter your PIN";
  else if (!PIN_PATTERN.test(pin)) errors.pin = "Your PIN is 6 numbers";

  return errors;
}

/** Keeps only digits and at most 6 of them, so the PIN field cannot hold anything else. */
export function cleanPin(input: string): string {
  return input.replace(/\D/g, "").slice(0, 6);
}

/** What the distributor guard (#89) does for each kind of access. */
export type DistributorGuardDecision =
  | "checking" // still asking: show nothing of the page yet
  | "show" // let them in
  | "sign_in" // send them to /sign-in?next=<page>
  | "wrong_role" // 403: an admin or reviewer
  | "deactivated"; // the profile is turned off (A-05)

/**
 * Decides what the distributor guard shows. Unlike the admin side, a distributor who is
 * signed in on this phone gets in when the server cannot be reached ("offline", "error"):
 * the distributor app must keep working without a network (D-03, D-36), and every API
 * request is still checked by the server when it reconnects.
 */
export function distributorGuardDecision(
  access: RoleAccess | null,
): DistributorGuardDecision {
  switch (access?.status) {
    case undefined:
      return "checking";
    case "allowed":
    case "offline":
    case "error":
      return "show";
    case "signed_out":
      return "sign_in";
    case "wrong_role":
      return "wrong_role";
    case "deactivated":
      return "deactivated";
  }
}
