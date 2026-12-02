/**
 * Browser-safe configuration. Only NEXT_PUBLIC_* variables reach the browser, and Next.js
 * inlines them at build time, so each one must be read with its full literal name.
 */

/** A setup mistake, not a user error: fail loudly so it is fixed before release. */
function missing(name: string): never {
  throw new Error(
    `${name} is not set. Copy client/.env.example to client/.env.local.`,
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
