# ReaderOps Client

Next.js 16 (TypeScript, App Router, Tailwind CSS v4) web application for the **ReaderOps** distributor PWA and admin dashboard.

> ReaderOps identifies people who may benefit from ready-made reading glasses, and refers everyone else to an eye care professional. It does not diagnose eye conditions.

## Getting Started

Requirements: Node.js 24+.

```bash
npm ci
cp .env.example .env.local
# Fill in NEXT_PUBLIC_* variables from the project settings
npm run dev
```

Format, then verify lint, formatting and production build before pushing (CI runs the same checks):

```bash
npm run format
npm run lint
npm run format:check
npm run build
```

Prettier owns formatting (double quotes, semicolons) and sorts Tailwind classes in a fixed
order. ESLint uses `eslint-config-prettier`, so it never reports formatting issues.

## Project Structure

```
src/
  app/                      Routes only (App Router)
    layout.tsx              Root layout: fonts, tokens, service worker
    page.tsx                /       Home: role chooser until #84 redirects by role
    not-found.tsx           404 for any unknown URL
    (distributor)/          Route group: not part of the URL
      layout.tsx            Distributor layout (phone first; app shell in #90)
      app/page.tsx          /app    Distributor home
    (auth)/                 Sign-in pages, outside both guards so they never redirect to themselves
      admin/sign-in/        /admin/sign-in  Admin email + password (#82)
      app/sign-in/          /app/sign-in    Distributor phone + PIN (#83)
    (admin)/                Route group: not part of the URL
      layout.tsx            Admin layout (360 to 1920px; dashboard shell in #87)
      admin/page.tsx        /admin  Admin dashboard
    test/page.tsx           /test   Standalone near vision screening (#67)
    dev/components/         /dev/components  Component demo page (#63)
  components/               Shared UI; reusable building blocks in components/ui
  lib/                      Shared logic with no UI (API client, auth, offline queue)
  screening/                The near vision screening flow and its logic
```

- **Distributor pages go under `app/(distributor)/app/`** so their URLs start with `/app`, and
  **admin pages under `app/(admin)/admin/`** so they start with `/admin`. The route guards
  (#86, #89) protect `/admin/*` and `/app/*`. Two groups must never produce the same URL.
- The groups let each side have its own layout while sharing one root layout, so moving
  between them is a client-side navigation, not a full reload.
- `/test` stays outside both groups: the screening area must be plain white with nothing else
  on screen (S-14), so it must not inherit a layout with a header or navigation.
- Use `<Link>` (or `ButtonLink`) for links between pages, never a plain `<a>` to an internal URL.

## Design Tokens (`src/app/globals.css`)

All design tokens are defined with Tailwind v4 `@theme` in [`src/app/globals.css`](src/app/globals.css) and loaded with `IBM Plex Sans` + `IBM Plex Mono` in [`src/app/layout.tsx`](src/app/layout.tsx). The palette is daylight-first for outdoor phone readability (`360px` to `1920px`, `X-19`) and reserves pure `#ffffff` / `#000000` for the near-vision screening area (`S-14`).

### Colours

| Token / Utility                    | Hex                   | Role                                            | WCAG contrast                                 |
| ---------------------------------- | --------------------- | ----------------------------------------------- | --------------------------------------------- |
| `bg-canvas`                        | `#f6f8fa`             | App shell and page backdrop                     | —                                             |
| `bg-surface`                       | `#ffffff`             | Cards, panels, and screening test area (`S-14`) | —                                             |
| `bg-surface-subtle`                | `#eef2f6`             | Recessed inputs, table headers, subtle fills    | —                                             |
| `bg-surface-hover`                 | `#e3e9f0`             | Hover state for subtle surfaces                 | —                                             |
| `text-ink`                         | `#0f172a`             | Primary headings and body copy                  | `17.85:1` on `surface`, `16.77:1` on `canvas` |
| `text-ink-muted`                   | `#475569`             | Secondary labels and supporting copy            | `7.58:1` on `surface`, `7.12:1` on `canvas`   |
| `text-ink-subtle`                  | `#526071`             | Placeholders, captions, metadata                | `6.42:1` on `surface`, `6.03:1` on `canvas`   |
| `bg-accent` / `text-accent`        | `#0b636b`             | Primary action, active nav, focus ring          | `6.97:1` white on `accent`                    |
| `bg-accent-hover`                  | `#09555c`             | Primary button hover                            | —                                             |
| `bg-accent-pressed`                | `#084e54`             | Primary button active/pressed                   | `9.43:1` white on pressed                     |
| `bg-accent-tint`                   | `#e6f3f4`             | Tinted selection / active pill background       | `6.14:1` `accent` on `accent-tint`            |
| `border-border`                    | `#d5dde6`             | Card dividers and table hairlines               | —                                             |
| `border-border-strong`             | `#738296`             | Interactive input and control borders           | `3.92:1` on `surface` (WCAG 1.4.11)           |
| `text-success` / `bg-success-tint` | `#146c3b` / `#e7f5ed` | `BUY` / verified / synced status                | `6.49:1` on `surface`, `5.77:1` on tint       |
| `text-warning` / `bg-warning-tint` | `#9a4300` / `#fff3e6` | `REFER` / low stock / quality flag              | `6.61:1` on `surface`, `6.05:1` on tint       |
| `text-danger` / `bg-danger-tint`   | `#b91c1c` / `#feecec` | `BLOCKED` / destructive / error state           | `6.47:1` on `surface`, `5.68:1` on tint       |
| `text-info` / `bg-info-tint`       | `#0b5394` / `#e8f1fa` | Protocol / informational notice                 | `7.84:1` on `surface`, `6.87:1` on tint       |

> Do not use status colours (`success`, `warning`, `danger`, `info`) for decorative accents.

### Type Scale & Fonts

- `font-sans`: `IBM Plex Sans` with system UI fallbacks
- `font-mono`: `IBM Plex Mono` (use `tabular-nums` for logMAR, dioptre powers, currency, and counts)
- `text-display` (`32px` / `1.18`), `text-title` (`24px` / `1.25`), `text-heading` (`19px` / `1.35`), `text-body` (`16px` / `1.5`), `text-label` (`14px` / `1.4`), `text-caption` (`13px` / `1.38`)

### Touch Targets, Spacing, Radius & Shadows

- **Touch targets:** Use `touch-target` (`min-w-touch min-h-touch`, `48px × 48px`) on every interactive control, and `touch-target-lg` (`64px × 64px`) on screening answer buttons (`S-45`).
- **Spacing & containers:** `p-gutter` (`16px`), `gap-section` (`24px`), `max-w-reading` (`42rem`), `max-w-shell` (`80rem`).
- **Radius:** `rounded-control` (`10px`), `rounded-card` (`14px`), `rounded-sheet` (`20px`), `rounded-pill` (`9999px`).
- **Shadows:** `shadow-card`, `shadow-elevated`, `shadow-focus`.
- **Accessibility defaults:** `3px` `:focus-visible` outline (`--color-focus`), `touch-action: manipulation` on interactive controls, `.skip-link` helper, and `prefers-reduced-motion` safeguards.

## UI Components (`src/components/ui`)

Shared building blocks for every screen. See them all, with every state, at
[`/dev/components`](http://localhost:3000/dev/components) (no real data; not indexed).

| Component                                                  | Use it for                                                   | Notes                                                                                                                                                                                                                                                                                           |
| ---------------------------------------------------------- | ------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `Button`                                                   | Every action                                                 | Full width, at least 48px tall. `variant`: `primary` (the one main action per screen), `tinted` (other actions), `inverse` (on an accent background), `danger` (hard-to-undo actions; confirm first). Optional `icon` and `loading`. Defaults to `type="button"`: pass `type="submit"` in forms |
| `ButtonLink`                                               | Going to another page ("Go to home")                         | Looks like `Button` (same `variant`s) but is a real link, built on Next.js `<Link>`                                                                                                                                                                                                             |
| `Input`                                                    | Text, phone and number fields                                | Always has a visible `label`; optional `hint` and `error`, linked for screen readers                                                                                                                                                                                                            |
| `Select`                                                   | Choosing one option                                          | The native `<select>`, so Android shows its own large picker. Pass `<option>` children                                                                                                                                                                                                          |
| `Card`                                                     | Grouping one item (a customer, a stock line)                 | White panel with border and shadow                                                                                                                                                                                                                                                              |
| `StepIndicator`                                            | Multi-step flows                                             | "Step 2 of 5" text plus a progress bar                                                                                                                                                                                                                                                          |
| `ToastProvider`, `useToast`                                | Short confirmations that need no decision ("Customer saved") | Announced to screen readers; disappears after 6 seconds or on tap. Wrap the app (or a layout) in `ToastProvider`                                                                                                                                                                                |
| `LoadingState`, `EmptyState`, `ErrorState`, `OfflineState` | The four states every screen needs                           | Icon, short title, one sentence, at most one action                                                                                                                                                                                                                                             |

Rules these components follow, from research on older users and users with low literacy:

- **No greyed-out disabled buttons.** They fail contrast and do not say what is missing (NHS and GOV.UK design systems). Let the tap happen and show an `error` instead. Use `loading` to stop a slow save being sent twice.
- **One `primary` button per screen**, labelled with a short verb ("Save customer", not "OK").
- **Icons never replace words.** Every icon sits next to a text label.
- **Native controls first** (`<select>`, `<input type="tel">`): they are faster on low-end phones and work with TalkBack.

## Calling the API (`src/lib/api.ts`)

Every call to the Laravel API goes through `apiRequest`. Never call `fetch` directly.

```ts
import { apiRequest, ApiError } from "@/lib/api";
import { useApiErrorToast } from "@/components/useApiErrorToast";

const showApiError = useApiErrorToast();
try {
  const customer = await apiRequest<Customer>("/api/customers", {
    method: "POST",
    body: { name, phone },
  });
} catch (error) {
  if (error instanceof ApiError && error.code === "validation_failed") {
    // show error.details next to the fields
  } else {
    showApiError(error); // the one consistent error toast
  }
}
```

- **Config:** `NEXT_PUBLIC_API_URL` in `.env.local` (see `.env.example`). It is read in `src/lib/env.ts`.
- **Errors:** every failure throws `ApiError` with `status`, `code`, `message`, `details`,
  `requestId` and `retryAfterSeconds`, matching the server's error shape (`docs/api.md`).
  Branch on `code`, never on `message`. The client adds three codes of its own:
  `network_error` (no connection), `timeout` and `invalid_response`.
- **Timeout:** 15 seconds by default (`timeoutMs` to change it). Built with `AbortController`
  because `AbortSignal.timeout()` is missing on older Chrome for Android (X-17).
- **Request IDs:** each call sends a new `X-Request-Id`, and the server logs it. Toasts for
  server faults show the first 8 characters ("Ref 9f1c2a4e") so a problem can be traced.
- **No automatic retries:** repeating a write is only safe through the offline queue (#107).
- **Sign-in:** the auth module (#81) calls `setAccessTokenProvider` once; every request then
  sends `Authorization: Bearer <token>`.
- **Server status:** `checkServerHealth()` reads `/api/health`; `<ServerStatus />` shows it.

## Offline (PWA)

The distributor app installs on Android and keeps working without a network (D-36 to D-39).

| Part           | File                               | What it does                                                                                                                                                             |
| -------------- | ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Manifest       | `src/app/manifest.ts`              | Name, icons, portrait, opens `/test`                                                                                                                                     |
| Service worker | `public/sw.js`                     | Pre-saves `/test` and `/app`; pages network first, falling back to the saved copy; static files cache first; never touches `/api/`. Only registered in production builds |
| Offline banner | `src/components/OfflineBanner.tsx` | Amber strip at the top while the app cannot connect                                                                                                                      |
| Connectivity   | `src/lib/connectivity.ts`          | `online`, `offline` (the phone has no network) or `unreachable` (it has one, but our requests fail)                                                                      |

- **Why not only `navigator.onLine`:** it can be trusted when it says offline, but "online" only
  means some network link exists. With a used-up data bundle it stays online while nothing
  loads, so a failed API request also switches the banner on until the next response arrives.
  There is no background polling, which would spend the distributor's data.
- **Placing the banner:** pass what that role can still do, and the page's content width, e.g.
  `<OfflineBanner consequence="You can still do screenings." widthClassName="max-w-reading" />`.
  It is in the distributor and admin layouts only. Not on the home page (no role yet), and
  **never on `/test`**: the screening area must stay plain white (S-14).
- **Changing `sw.js`:** bump `VERSION` so phones drop the old cache.
- **Testing offline:** `npm run build && npm start` (the service worker is off in `npm run dev`),
  open `/app` once, then in Chrome DevTools > Application > Service workers tick **Offline** and
  reload. Lighthouse no longer has a PWA check (removed in 2024); use DevTools > Application >
  **Manifest** for installability instead.

## Home screens and sample data

Each role lands on a home that shows what needs doing first, then totals:

- **Distributor (`/app`):** the screening first (their core job), then **Needs attention** (stock
  deliveries to confirm, low lens powers, referred customers to follow up, records not sent
  yet) and **This month** (screenings, sales, earnings).
- **Admin (`/admin`):** **Needs attention** (quality flags, low store stock, unconfirmed
  allocations, overdue credit, open referrals, payouts due), each opening its section, and
  **This week**. Sections under `/admin/<section>` show a placeholder until their ticket builds
  them (`adminSections.ts`). Admins never
  run screenings.

The numbers come from `src/lib/sampleData.ts` until their endpoints exist; each field has a
`TODO(#…)` naming the ticket that replaces it, and both screens say "Sample numbers" on screen.
Shared pieces: `AttentionList` (only items with a count above 0; "Nothing needs attention right
now" otherwise) and `StatTiles` in `src/components/dashboard`.

## Auth (`src/lib/auth.ts`)

The one auth module the whole app uses. Sign-in goes straight to Supabase Auth (Laravel never
sees a password); the role comes from `GET /api/me`. Built on `@supabase/auth-js` only, not the
full `supabase-js`: the client never queries the database, and the auth package is less than
half the size (X-18). Needs `NEXT_PUBLIC_SUPABASE_URL` and `NEXT_PUBLIC_SUPABASE_ANON_KEY`.

| Function                        | Use it for                                                                                                                   |
| ------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| `signInDistributor(phone, pin)` | Distributor sign-in screen (#83). Accepts Ghana numbers as typed (`024 123 4567`); PIN is 6 digits                           |
| `signInAdmin(email, password)`  | Admin sign-in screen (#82)                                                                                                   |
| `getSession()`                  | Is anyone signed in on this device? Works offline. `null` when signed out                                                    |
| `getUser()`                     | The signed-in person's profile (`id`, `full_name`, `role`, `status`) from `/api/me`. Cached per user. `null` when signed out |
| `onChange(callback)`            | Re-render when someone signs in or out. Returns the function that stops listening                                            |
| `signOut()`                     | Sign out on this device (works offline)                                                                                      |

```ts
import { getUser, signInDistributor, SignInError } from "@/lib/auth";

try {
  await signInDistributor(phone, pin);
  const me = await getUser(); // me.role === "distributor" → go to /app (#84)
} catch (error) {
  if (error instanceof SignInError) {
    // error.reason: "invalid_phone" | "wrong_credentials" | "deactivated"
    //             | "too_many_attempts" | "network_error"
  }
}
```

- **Tokens:** importing `@/lib/auth` connects it to the API client, so every `apiRequest`
  sends `Authorization: Bearer <access token>`. Supabase refreshes the token by itself.
- **Session:** kept on the device (`localStorage`, key `readerops-auth`), so a distributor stays
  signed in through days without a network (D-03, #84).
- **Phone logins:** a phone becomes the internal login `233241234567@phone.readerops.invalid`
  (`src/lib/phone.ts`); see `docs/auth.md` > Distributor sign-in.
- Route guards (#86, #89) should check `getSession()` first (offline-safe), then `getUser()`
  for the role.

## Route guards

**Admin pages (`/admin/*`, #86):** `AdminGuard` in `app/(admin)/layout.tsx` shows a page only to a
signed-in, active admin. It uses `checkRoleAccess("admin")` from `src/lib/roleAccess.ts`:

| Who                                                 | What they see                                                     |
| --------------------------------------------------- | ----------------------------------------------------------------- |
| Signed out, or an expired token (401)               | Sent to `/admin/sign-in?next=<page>`                              |
| Active admin                                        | The page                                                          |
| Distributor                                         | 403 "This page is for admins", with **Go to the distributor app** |
| Deactivated or missing profile (403 from `/api/me`) | "Your account is turned off", with **Sign out**                   |
| Server unreachable                                  | "Cannot connect", with **Try again** (admin works online only)    |
| While checking                                      | "Loading…" (admin content never flashes)                          |

- The guard is for screens only. The real protection is the API: every `/api/admin/*` request
  checks the role on the server, and admin pages hold no data of their own.
- `/admin/sign-in` (#82) lives in the `(auth)` route group, outside the guard, so it never
  redirects to itself. It signs in with `signInAdmin`, then returns the admin to `next` only if
  `safeAdminNext` (`src/lib/adminSignIn.ts`) says it is an admin page on this site, so a crafted
  link cannot forward them elsewhere. Field mistakes show next to the field; sign-in failures
  (wrong details, account turned off, too many tries, no connection) show in `TopModal`. No
  second-factor step yet: MFA is off and out of scope (docs/auth.md, A-54).
  **Distributor pages (`/app/*`, #89):** `DistributorGuard` in `app/(distributor)/layout.tsx` shows a
  page only to a signed-in, active distributor, using `checkRoleAccess("distributor")`. What it does
  for each case is decided by `distributorGuardDecision` (`src/lib/distributorSignIn.ts`, tested):

| Who                                                    | What they see                                                           |
| ------------------------------------------------------ | ----------------------------------------------------------------------- |
| Signed out, or an expired token (401)                  | Sent to `/app/sign-in?next=<page>`, and back to that page after         |
| Active distributor                                     | The page                                                                |
| Signed in on this phone, but the server is unreachable | **The page.** The distributor app works offline (D-03, D-36)            |
| Admin                                                  | 403 "This page is for distributors", with **Go to the admin dashboard** |
| Deactivated or missing profile (403 from `/api/me`)    | "Your account is turned off", with **Sign out** (A-05)                  |
| While checking                                         | "Loading…" (distributor content never flashes)                          |

- The one deliberate difference from the admin guard is the offline row: admin pages need the
  server, distributor pages must not. The server still checks role and ownership on every
  `/api/distributor/*` request once the phone reconnects.
- The header and offline banner stay visible in every state; they show nothing personal.

**Distributor sign-in (`/app/sign-in`, #83):** phone + PIN, built like the admin sign-in.

- Both fields open the number keypad (`type="tel"`, and `inputMode="numeric"` on the PIN,
  which keeps only 6 digits whatever is typed or pasted). Any common Ghana form works:
  `024 123 4567`, `+233 24 123 4567`, `0241234567`.
- Field mistakes show next to the field; sign-in failures show in `TopModal`: wrong phone or
  PIN (with "ask Eyecon to reset it", since there is no self-service reset), account turned off
  (A-05), too many tries (X-11), no connection.
- After Supabase accepts the PIN, the profile is checked with `checkRoleAccess("distributor")`:
  a distributor goes to `next` if `safeDistributorNext` (`src/lib/distributorSignIn.ts`) says it
  is a distributor page, otherwise `/app`; an admin goes to `/admin`; a turned-off profile is
  signed out again with the "turned off" message. If the API is unreachable they still go in:
  the distributor app works offline.
- Both sign-ins check `next` with `safeNextWithin` (`src/lib/safeNext.ts`).

## Admin frame (`src/components/admin`, #87)

Every admin page sits inside `AdminShell`, which `AdminGuard` renders only for a signed-in admin
(everyone else sees the guard's message under a plain header, with no admin menu).

| Width                                | Navigation                                                                   |
| ------------------------------------ | ---------------------------------------------------------------------------- |
| 1024px and up                        | Sidebar, always visible                                                      |
| Below 1024px (phones, 768px tablets) | Top bar with a labelled **Menu** button that opens the same menu in a drawer |

- **Sections** come from `adminSections.ts`: title, Lucide icon, and the ticket that builds the
  page. `ADMIN_MENU_GROUPS` groups them (People; Stock and money; Programme), with Dashboard at
  the top and Settings at the bottom. Add a section there and it appears in the menu, the
  dashboard links and the `/admin/<section>` placeholder.
- **Drawer:** a native `<dialog>` opened with `showModal()`, so the browser keeps focus inside,
  makes the page behind it inert, closes on Escape or the Android back gesture, and returns focus
  to the Menu button. It also closes when a page is chosen or the dimmed area is tapped.
- The current page has `aria-current="page"`. The signed-in admin's name and **Sign out** sit at
  the bottom of the menu.
- Icons: [Lucide](https://lucide.dev) (`lucide-react`). Next.js already optimises its imports,
  so only the icons used are bundled.
