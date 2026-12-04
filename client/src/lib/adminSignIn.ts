/** Rules for the admin sign-in form (#82), kept out of the component so they can be tested. */

import { safeNextWithin } from "./safeNext";

const ADMIN_HOME = "/admin";

/**
 * Where to go after signing in: the `next` page the guard (#86) sent along, but only if it is
 * an admin page on this site (see safeNextWithin), otherwise the dashboard.
 */
export function safeAdminNext(next: string | null | undefined): string {
  return safeNextWithin(next, ADMIN_HOME);
}

export type SignInFieldErrors = { email?: string; password?: string };

/** Checks the fields before anything is sent. Empty when both are fine. */
export function validateAdminSignIn(
  email: string,
  password: string,
): SignInFieldErrors {
  const errors: SignInFieldErrors = {};
  const trimmed = email.trim();

  if (!trimmed) errors.email = "Enter your email address";
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed)) {
    errors.email = "Enter an email address like name@example.com";
  }
  if (!password) errors.password = "Enter your password";

  return errors;
}
