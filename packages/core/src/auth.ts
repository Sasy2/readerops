import {
  GoTrueClient,
  isAuthError,
  isAuthRetryableFetchError,
  type Session,
} from "@supabase/auth-js";
import { apiRequest, setAccessTokenProvider } from "./api";
import { supabaseAnonKey, supabaseUrl } from "./env";
import { readSavedSession, withinOfflineGrace } from "./offlineSession";
import { normalizeGhanaPhone, phoneLoginEmail } from "./phone";

/**
 * The one auth module the whole app uses (#81). See client/README.md > Auth.
 *
 * Sign-in goes straight to Supabase Auth; Laravel never sees a password (docs/auth.md). The
 * session is kept on the device and refreshed automatically, so a distributor stays signed in
 * through days without a network (D-03, #84). Every API request sends the current access token.
 *
 * Only `@supabase/auth-js` is used, not the full `supabase-js`: the client never talks to the
 * database directly, and the auth-only package is less than half the size (X-18).
 */

export type { Session };

/** The signed-in person, from GET /api/me. The role decides which side of the app they see. */
export type Me = {
  id: string;
  full_name: string;
  role: "admin" | "distributor" | "reviewer";
  status: "active" | "deactivated";
  /** Distributors only; null until regions exist (#20). */
  region?: string | null;
  community?: string | null;
  /** Distributors only. A-04: false until an admin records their training; no screening until true. */
  can_screen?: boolean;
};

export type SignInFailure =
  | "invalid_phone" // not a Ghana phone number
  | "wrong_credentials" // wrong phone/email or PIN/password
  | "deactivated" // the account was disabled by an admin (A-05)
  | "too_many_attempts" // rate limited (X-11)
  | "captcha_failed" // Supabase refused the CAPTCHA token (#151)
  | "network_error"; // could not reach Supabase

/** Thrown by the sign-in functions. Screens choose their wording from `reason`. */
export class SignInError extends Error {
  readonly reason: SignInFailure;

  constructor(reason: SignInFailure) {
    super(reason);
    this.name = "SignInError";
    this.reason = reason;
  }
}

let client: GoTrueClient | null = null;

/** Where the session is saved on the device (localStorage). */
const STORAGE_KEY = "readerops-auth";

/** Created on first use, in the browser only: the session lives in localStorage. */
function authClient(): GoTrueClient {
  client ??= new GoTrueClient({
    url: `${supabaseUrl()}/auth/v1`,
    headers: { apikey: supabaseAnonKey() },
    storageKey: STORAGE_KEY,
    persistSession: true,
    autoRefreshToken: true,
    // Lets an invited admin's email link sign them in to set a password (docs/auth.md).
    detectSessionInUrl: true,
  });
  return client;
}

const isBrowser = () => typeof window !== "undefined";

/**
 * The current session, or null when signed out. Works offline: it is read from the device.
 *
 * D-03 (#84): the access token lasts an hour. Offline, Supabase cannot refresh it, so the
 * client keeps the session saved but reports none. When the refresh failed only because the
 * network is down, the saved session is used for up to OFFLINE_SESSION_DAYS since its last
 * refresh, so a distributor stays signed in through days without a network. A rejected token
 * still signs them out, and the client refreshes it normally once the phone is back online.
 */
export async function getSession(): Promise<Session | null> {
  if (!isBrowser()) return null;
  const { data, error } = await authClient().getSession();
  if (data.session) return data.session;
  if (!isAuthRetryableFetchError(error)) return null;

  const saved = readSavedSession(window.localStorage, STORAGE_KEY);
  return saved && withinOfflineGrace(saved) ? saved : null;
}

// Every API call sends the current token (#65's hook), refreshed by auth-js when needed.
setAccessTokenProvider(async () => (await getSession())?.access_token ?? null);

let cachedMe: { userId: string; me: Me } | null = null;

/**
 * The signed-in person's profile from GET /api/me, or null when signed out. Cached per user,
 * so screens can call it freely; the cache clears whenever the session changes.
 * Throws ApiError if the server refuses (e.g. 403 for a deactivated profile).
 */
export async function getUser(): Promise<Me | null> {
  const session = await getSession();
  if (!session) return null;
  if (cachedMe?.userId === session.user.id) return cachedMe.me;

  const { data: me } = await apiRequest<{ data: Me }>("/api/me");
  cachedMe = { userId: session.user.id, me };
  return me;
}

/**
 * Calls `callback` whenever the session changes (sign-in, sign-out, token refresh).
 * Returns the function that stops listening.
 */
export function onChange(callback: (session: Session | null) => void) {
  if (!isBrowser()) return () => undefined;
  const { data } = authClient().onAuthStateChange((_event, session) => {
    if (cachedMe?.userId !== session?.user.id) cachedMe = null;
    callback(session);
  });
  return () => data.subscription.unsubscribe();
}

/**
 * Distributor sign-in with phone + PIN (#83). Throws SignInError.
 * @param captchaToken the Turnstile token (#151), when CAPTCHA is on
 */
export async function signInDistributor(
  phone: string,
  pin: string,
  captchaToken?: string,
) {
  const e164 = normalizeGhanaPhone(phone);
  if (!e164) throw new SignInError("invalid_phone");
  return signIn(phoneLoginEmail(e164), pin, captchaToken);
}

/**
 * Admin sign-in with email + password (#82). Throws SignInError.
 * @param captchaToken the Turnstile token (#151), when CAPTCHA is on
 */
export async function signInAdmin(
  email: string,
  password: string,
  captchaToken?: string,
) {
  return signIn(email.trim(), password, captchaToken);
}

async function signIn(
  email: string,
  password: string,
  captchaToken?: string,
): Promise<Session> {
  const { data, error } = await authClient().signInWithPassword({
    email,
    password,
    // #151: Supabase checks the token when CAPTCHA is turned on (Attack Protection).
    ...(captchaToken ? { options: { captchaToken } } : {}),
  });
  if (error || !data.session) throw new SignInError(signInFailure(error));
  cachedMe = null;
  return data.session;
}

function signInFailure(error: unknown): SignInFailure {
  if (isAuthRetryableFetchError(error)) return "network_error";
  if (isAuthError(error)) {
    if (error.code === "user_banned") return "deactivated";
    if (error.code === "captcha_failed") return "captcha_failed";
    if (error.code === "over_request_rate_limit" || error.status === 429) {
      return "too_many_attempts";
    }
  }
  return "wrong_credentials";
}

/**
 * Signs out on this device only. "local" works offline and does not end the person's
 * sessions on other devices.
 */
export async function signOut(): Promise<void> {
  cachedMe = null;
  if (!isBrowser()) return;
  await authClient().signOut({ scope: "local" });
}
