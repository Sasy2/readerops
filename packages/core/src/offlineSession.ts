import type { Session } from "@supabase/auth-js";

/**
 * D-03: how long a distributor stays signed in on their phone without reaching Supabase.
 * Counted from the last time the session was refreshed, which only happens online.
 */
export const OFFLINE_SESSION_DAYS = 7;

const DAY_MS = 24 * 60 * 60 * 1000;

/**
 * Whether a saved session may still be used while the phone cannot reach Supabase (#84).
 *
 * Supabase access tokens last an hour (`expires_in`), and a refresh sets `expires_at` to one
 * `expires_in` later, so the last refresh happened at `expires_at - expires_in`. Within
 * OFFLINE_SESSION_DAYS of that, the distributor stays signed in; after it, they must sign in
 * again (which needs a connection). The server still refuses an expired token, so this only
 * keeps the offline screens open: nothing is trusted that the server has not checked.
 *
 * @param session the saved session (only its expiry fields are read)
 * @param now the current time in ms, for tests
 */
export function withinOfflineGrace(
  session: Pick<Session, "expires_at" | "expires_in">,
  now = Date.now(),
): boolean {
  if (!session.expires_at || !session.expires_in) return false;
  const lastRefreshedMs = (session.expires_at - session.expires_in) * 1000;
  return now - lastRefreshedMs < OFFLINE_SESSION_DAYS * DAY_MS;
}

/**
 * The session the Supabase client saved on this device under `storageKey`, or null when there
 * is none or it is not a session. Read directly because the client reports no session while a
 * refresh is failing offline, even though it keeps the session saved.
 */
export function readSavedSession(
  storage: Pick<Storage, "getItem">,
  storageKey: string,
): Session | null {
  try {
    const saved = JSON.parse(
      storage.getItem(storageKey) ?? "null",
    ) as Session | null;
    return saved?.access_token && saved.refresh_token && saved.user
      ? saved
      : null;
  } catch {
    return null;
  }
}
