/**
 * Where to go after signing in: the `next` page a route guard sent along (#86, #89), but only
 * if it is a page inside `home` on this site and not the sign-in page itself. Anything else
 * (another site, "//evil.example", the other side of the app) falls back to `home`, so a
 * crafted link cannot send a freshly signed-in person elsewhere (an open redirect).
 *
 * @param next the requested page, e.g. "/app/stock?tab=2" or null
 * @param home the side's home path: "/admin" or "/app"
 * @returns a local path inside `home`, or `home` itself
 */
export function safeNextWithin(
  next: string | null | undefined,
  home: string,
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

  const isInside = url.pathname === home || url.pathname.startsWith(`${home}/`);
  const isSignIn = url.pathname.startsWith(`${home}/sign-in`);
  if (url.origin !== base || !isInside || isSignIn) return home;

  return `${url.pathname}${url.search}${url.hash}`;
}
