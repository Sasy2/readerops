/**
 * Where to go after signing in: the `next` page a route guard sent along (#86, #89), but only
 * if it is a page on this site and not the sign-in page itself. Anything else (another site,
 * "//evil.example", "/\evil", a script URL) falls back to `home`, so a crafted link cannot
 * send a freshly signed-in person elsewhere (an open redirect).
 *
 * Each app has its own domain (#161), so any local path belongs to the app that asked.
 *
 * @param next the requested page, e.g. "/stock?tab=2" or null
 * @param home where to go when `next` is missing or unsafe (default "/")
 * @param signInPath the app's sign-in page, never a destination (default "/sign-in")
 * @returns a local path on this site
 */
export function safeNext(
  next: string | null | undefined,
  home = "/",
  signInPath = "/sign-in",
): string {
  if (!next?.startsWith("/") || next.startsWith("//") || next.includes("\\")) {
    return home;
  }

  // Resolve against a placeholder origin: if the origin changes, it was not a local path.
  const base = "https://readerops.invalid";
  let url: URL;
  try {
    url = new URL(next, base);
  } catch {
    return home;
  }

  const isSignIn =
    url.pathname === signInPath || url.pathname.startsWith(`${signInPath}/`);
  if (url.origin !== base || isSignIn) return home;

  return `${url.pathname}${url.search}${url.hash}`;
}
