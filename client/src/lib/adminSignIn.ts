/** Rules for the admin sign-in form (#82), kept out of the component so they can be tested. */

const ADMIN_HOME = "/admin";

/**
 * Where to go after signing in: the `next` page the guard (#86) sent along, but only if it is
 * an admin page on this site. Anything else (another site, "//evil.example", "/app") falls
 * back to the dashboard, so a crafted link cannot send a freshly signed-in admin elsewhere
 * (an open redirect).
 */
export function safeAdminNext(next: string | null | undefined): string {
  if (!next?.startsWith("/") || next.startsWith("//") || next.includes("\\")) {
    return ADMIN_HOME;
  }

  // Resolve against a placeholder origin: if the origin changes, it was not a local path.
  const base = "https://readerops.invalid";
  let url: URL;
  try {
    url = new URL(next, base);
  } catch {
    return ADMIN_HOME;
  }

  const isAdminPage =
    url.pathname === ADMIN_HOME || url.pathname.startsWith(`${ADMIN_HOME}/`);
  const isSignIn = url.pathname.startsWith(`${ADMIN_HOME}/sign-in`);
  if (url.origin !== base || !isAdminPage || isSignIn) return ADMIN_HOME;

  return `${url.pathname}${url.search}${url.hash}`;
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
