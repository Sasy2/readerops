/** Rules for the invite-an-admin form (#103), kept out of the component so they can be tested. */

export type InviteAdminErrors = { fullName?: string; email?: string };

/** Checks the fields before anything is sent. Empty when both are fine. */
export function validateInviteAdmin(
  fullName: string,
  email: string,
): InviteAdminErrors {
  const errors: InviteAdminErrors = {};
  const name = fullName.trim();
  const address = email.trim();

  if (!name) errors.fullName = "Enter their full name";
  else if (name.length > 120) errors.fullName = "Use 120 characters or fewer";

  if (!address) errors.email = "Enter their email address";
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(address)) {
    errors.email = "Enter an email address like name@example.com";
  }

  return errors;
}

/**
 * Turns the server's field errors (422, `{ field: [messages] }`) into the form's fields, e.g.
 * "This email already has an account." on the email field.
 */
export function serverInviteErrors(
  details: Record<string, string[]> | null,
): InviteAdminErrors {
  return {
    fullName: details?.full_name?.[0],
    email: details?.email?.[0],
  };
}
