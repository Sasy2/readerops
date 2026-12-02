/**
 * Browser-safe configuration. Only NEXT_PUBLIC_* variables reach the browser, and Next.js
 * inlines them at build time, so each one must be read with its full literal name.
 */

/** Base URL of the Laravel API, without a trailing slash (e.g. http://localhost:8000). */
export function apiBaseUrl(): string {
  const url = process.env.NEXT_PUBLIC_API_URL;
  if (!url) {
    // A setup mistake, not a user error: fail loudly so it is fixed before release.
    throw new Error(
      "NEXT_PUBLIC_API_URL is not set. Copy client/.env.example to client/.env.local.",
    );
  }
  return url.replace(/\/+$/, "");
}
