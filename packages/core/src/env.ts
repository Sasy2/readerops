/**
 * Browser-safe configuration. Only NEXT_PUBLIC_* variables reach the browser, and Next.js
 * inlines them at build time, so each one must be read with its full literal name.
 */

/** A setup mistake, not a user error: fail loudly so it is fixed before release. */
function missing(name: string): never {
  throw new Error(
    `${name} is not set. Copy the app's .env.example to .env.local (apps/<app>/).`,
  );
}

/** Base URL of the Laravel API, without a trailing slash (e.g. http://localhost:8000). */
export function apiBaseUrl(): string {
  const url = process.env.NEXT_PUBLIC_API_URL;
  if (!url) missing("NEXT_PUBLIC_API_URL");
  return url.replace(/\/+$/, "");
}

/** Supabase project URL, without a trailing slash. */
export function supabaseUrl(): string {
  const url = process.env.NEXT_PUBLIC_SUPABASE_URL;
  if (!url) missing("NEXT_PUBLIC_SUPABASE_URL");
  return url.replace(/\/+$/, "");
}

/** Supabase anon (public) key. Never the service role key (AGENTS.md, X-16). */
export function supabaseAnonKey(): string {
  const key = process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY;
  if (!key) missing("NEXT_PUBLIC_SUPABASE_ANON_KEY");
  return key;
}

/**
 * Cloudflare Turnstile site key (#151), or null when CAPTCHA is not set up. Optional, so local
 * work needs no Cloudflare account; it must be set wherever Supabase has CAPTCHA turned on.
 * The secret key goes only into Supabase, never here.
 */
export function turnstileSiteKey(): string | null {
  return process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY || null;
}

/**
 * The admin app's address (#161), e.g. https://admin.example.com. The distributor app links
 * there when an admin opens it by mistake.
 */
export function adminAppUrl(): string {
  const url = process.env.NEXT_PUBLIC_ADMIN_APP_URL;
  if (!url) missing("NEXT_PUBLIC_ADMIN_APP_URL");
  return url.replace(/\/+$/, "");
}

/**
 * The distributor app's address (#161), e.g. https://app.example.com. The admin app links
 * there when a distributor opens it by mistake.
 */
export function distributorAppUrl(): string {
  const url = process.env.NEXT_PUBLIC_DISTRIBUTOR_APP_URL;
  if (!url) missing("NEXT_PUBLIC_DISTRIBUTOR_APP_URL");
  return url.replace(/\/+$/, "");
}
