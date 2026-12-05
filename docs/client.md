# ReaderOps client apps

Two Next.js 16 apps (TypeScript, App Router, Tailwind CSS v4) that share one design system
(#161). They build, deploy and run separately, each on its own domain:

| App | Folder | Domain | What it is |
| --- | --- | --- | --- |
| **Distributor** | `apps/distributor` | `app.<domain>` (dev: <http://localhost:3000>) | The phone PWA: installable, works offline, near vision screening, phone + PIN sign-in |
| **Admin** | `apps/admin` | `admin.<domain>` (dev: <http://localhost:3001>) | The desktop dashboard: email + password sign-in, online only, no PWA |

Shared code lives in two packages that both apps import by name:

| Package | Folder | What it holds |
| --- | --- | --- |
| `@readerops/ui` | `packages/ui` | Design tokens (`tokens.css`) and every shared component: `Button`, `Input`, `TopModal`, `StateMessage`, `AppHeader`, `BrandMark`, `OfflineBanner`, icons… |
| `@readerops/core` | `packages/core` | Logic with no UI: API client, auth module, phone numbers, safe redirects, env, connectivity, role checks |

> ReaderOps identifies people who may benefit from ready-made reading glasses, and refers everyone else to an eye care professional. It does not diagnose eye conditions.

## Getting started

Requirements: Node.js 24+. Run everything from the **repository root**: it is an npm
workspace, so one install links the packages into both apps.

```bash
npm install                                  # once, at the repo root
cp apps/distributor/.env.example apps/distributor/.env.local
cp apps/admin/.env.example apps/admin/.env.local
# Fill in the NEXT_PUBLIC_* values (README > Running it locally)

npm run dev:distributor                      # http://localhost:3000
npm run dev:admin                            # http://localhost:3001, in a second terminal
```

Before pushing (CI runs the same checks, once per app):

```bash
npm run format          # Prettier, whole client
npm run lint            # every workspace
npm run typecheck
npm test
npm run build
```

One app only: add `-w @readerops/distributor` or `-w @readerops/admin`, e.g.
`npm run build -w @readerops/admin`.

Prettier owns formatting (double quotes, semicolons) and sorts Tailwind classes in a fixed
order. ESLint uses `eslint-config-prettier`, so it never reports formatting issues.

## Project structure

```
apps/
  distributor/src/
    app/
      layout.tsx            Root layout: fonts, tokens, service worker, install metadata
      manifest.ts           PWA manifest (start_url /)
      (app)/layout.tsx      Guarded frame (#89): offline banner, header
      (app)/page.tsx        /          Distributor home
      sign-in/              /sign-in   Phone + PIN (#83), outside the guard
      test/page.tsx         /test      Near vision screening (#67), signed-in distributors only
    components/             DistributorGuard, ServiceWorker
    lib/distributorSignIn   Sign-in rules and the guard decision (tested)
    screening/              The near vision screening flow and its logic
    public/                 sw.js (offline), icons
  admin/src/
    app/
      layout.tsx            Root layout: fonts, tokens (no PWA)
      (dashboard)/layout.tsx  Guarded admin frame (#86, #87)
      (dashboard)/page.tsx  /          Admin dashboard
      (dashboard)/<section>/ /<section> One folder per admin section (adminSections.ts)
      sign-in/              /sign-in   Email + password (#82), outside the guard
      dev/components/       /dev/components  Component demo page (#63)
    components/admin/       AdminGuard, AdminShell, adminSections
    lib/adminSignIn         Sign-in rules (tested)
packages/
  ui/src/                   tokens.css + shared components
  core/src/                 shared logic + its tests
```

- **App code imports shared code by package name:** `@readerops/ui/Button`,
  `@readerops/core/auth`. Inside an app, `@/…` means that app's own `src/`.
- **The packages never import from an app.** If two apps need something, it goes in a
  package; if only one does, it stays in that app.
- **Each app's `globals.css`** imports Tailwind, then `packages/ui/src/tokens.css`, then adds
  only its own styles (the distributor adds the screening's swipe hint).
- `/test` is guarded like every distributor page, but outside the app frame:
  `<DistributorGuard bare>` checks the sign-in and loads the session (so API calls carry the
  token) without the header and bottom navigation, because the screening area must be plain
  white with nothing else on screen (S-14). A page outside the guard must not call
  `/api/distributor/*`: nothing would attach the token.
- Use `<Link>` (or `ButtonLink`) for links inside an app. Links to the **other** app are full
  URLs from env: `adminAppUrl()` and `distributorAppUrl()` in `@readerops/core/env`.

## Deploying

Each app is its own Vercel project, so they deploy and roll back independently:

| Vercel project | Root directory | Env (Production) |
| --- | --- | --- |
| Distributor | `apps/distributor` | `NEXT_PUBLIC_API_URL`, `NEXT_PUBLIC_SUPABASE_URL`, `NEXT_PUBLIC_SUPABASE_ANON_KEY`, `NEXT_PUBLIC_ADMIN_APP_URL` |
| Admin | `apps/admin` | `NEXT_PUBLIC_API_URL`, `NEXT_PUBLIC_SUPABASE_URL`, `NEXT_PUBLIC_SUPABASE_ANON_KEY`, `NEXT_PUBLIC_DISTRIBUTOR_APP_URL` |

Vercel detects the npm workspace and installs from the repo root, so the packages are
available to both. The API's `CLIENT_URL` (in `server/.env`) must list **both** app origins,
comma-separated, or the browser blocks the API calls (CORS).

## Design Tokens (`packages/ui/src/tokens.css`)

All design tokens are defined with Tailwind v4 `@theme` in [`packages/ui/src/tokens.css`](src/app/globals.css) and loaded with `IBM Plex Sans` + `IBM Plex Mono` in [each app's `src/app/layout.tsx`](src/app/layout.tsx). The palette is daylight-first for outdoor phone readability (`360px` to `1920px`, `X-19`) and reserves pure `#ffffff` / `#000000` for the near-vision screening area (`S-14`).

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

## UI Components (`packages/ui/src`)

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
| `useApiData`, `ApiDataError` (`@readerops/ui/ApiData`)       | Pages that read from the API                                 | `useApiData<T>(path)` GETs on open and returns `{ data, loading, error, reload }`; `data` keeps the last answer while `reload()` runs, so a refresh after a save does not blank the page. `ApiDataError` shows the offline or error state with "Try again" |
| `Badge`                                                    | A status word ("Active", "Overdue")                          | Tinted pill; `tone`: `success`, `warning`, `danger`, `info`, `neutral`. The word carries the meaning, never the colour alone |
| `Pager`                                                    | The server's 50-per-page lists                               | "Page 2 of 5" with Previous and Next (labels can change); renders nothing when there is one page |
| `TopModal`                                                 | Messages that need attention, and confirmations              | Drops in at the top. Pass `onAction` to make it a confirmation: action plus **Cancel**, focus starts on Cancel, `actionVariant="danger"` for hard-to-undo actions, `loading` while it runs. `children` go above the buttons (e.g. a field the action needs) |

Rules these components follow, from research on older users and users with low literacy:

- **No greyed-out disabled buttons.** They fail contrast and do not say what is missing (NHS and GOV.UK design systems). Let the tap happen and show an `error` instead. Use `loading` to stop a slow save being sent twice.
- **One `primary` button per screen**, labelled with a short verb ("Save customer", not "OK").
- **Icons never replace words.** Every icon sits next to a text label.
- **Native controls first** (`<select>`, `<input type="tel">`): they are faster on low-end phones and work with TalkBack.

## Calling the API (`packages/core/src/api.ts`)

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

- **Config:** `NEXT_PUBLIC_API_URL` in `.env.local` (see `.env.example`). It is read in `packages/core/src/env.ts`.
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
- **Lists:** `ApiList<T>` is a whole list (`{ data }`); `ApiPage<T>` is one page of a
  paginated one (`{ data, meta: { current_page, last_page, total } }`, 50 per page).
- **Files** (#116): `apiDownload(path)` GETs a file the API makes, such as a CSV export, and
  returns a `Blob`. It sends the same token, request id and timeout as `apiRequest` and throws
  the same `ApiError`s. A plain link can't download these, because it can't send the token.
  Save it with `saveFile(blob, filename)` (`@readerops/core/saveFile`). The browser can't read
  the server's `Content-Disposition` across origins yet (#259), so name the file yourself.

### Shared stock helpers (`packages/core/src`)

| Module | What it gives |
| --- | --- |
| `lensPower.ts` | `stockedLensPowers()` (+1.00 to +3.00 in 0.25 steps, A-78, same as `server/config/protocol.php`) and `formatLensPower(2.25)` → `"+2.25"` |
| `quantity.ts` | `quantityError(text, max, min = 1)`: the message for a typed number of pairs, or undefined |
| `formatDate.ts` | `formatDate` ("4 Dec 2026"), `formatDateTime` ("4 Dec 2026, 14:05") and `todayIso()` ("2026-12-04", for date fields) |
| `money.ts` | `formatPesewas(5000)` → `"GH₵ 50.00"`, `parseCedis("50.5")` → `{ pesewas: 5050 }` (exact, no floats), `pesewasToCedisText`. The API counts money in whole pesewas; screens show and take cedis |
| `stockRequest.ts` | The `StockRequest` type both apps receive (D-24) |

## Offline (PWA)

The distributor app installs on Android and keeps working without a network (D-36 to D-39).

| Part           | File                               | What it does                                                                                                                                                             |
| -------------- | ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Manifest       | `apps/distributor/src/app/manifest.ts`              | Name, icons, portrait, opens `/test`                                                                                                                                     |
| Service worker | `apps/distributor/public/sw.js`    | Pre-saves `/`, `/sign-in` and `/test`; pages network first, falling back to the saved copy; static files cache first; never touches `/api/`. Only registered in production builds |
| Offline banner | `packages/ui/src/OfflineBanner.tsx` | Amber strip at the top while the app cannot connect                                                                                                                      |
| Connectivity   | `packages/core/src/connectivity.ts`          | `online`, `offline` (the phone has no network) or `unreachable` (it has one, but our requests fail)                                                                      |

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
  open the distributor app's `/` once, then in Chrome DevTools > Application > Service workers tick **Offline** and
  reload. Lighthouse no longer has a PWA check (removed in 2024); use DevTools > Application >
  **Manifest** for installability instead.

## Home screens

Each role lands on a home that shows what needs doing first. **No screen ever shows sample
numbers (#234):** every figure comes from the server, and an item or screen whose endpoint does
not exist yet is left out until it does.

- **Distributor (distributor app `/`):** a two-tone greeting (`components/home/HomeGreeting.tsx`),
  the screening as a picture card opening `/test` (their core job), **Your stock**
  (`components/home/StockSummary.tsx`: a ring with how many powers are well stocked, deliveries
  to check, powers running low and pairs held, opening `/stock`), then **Quick actions**.
  Referrals to follow up (#42), records not sent yet (#107), the month's activity (#58) and
  earnings (#47, #51) join once their data exists.
- **Admin (admin app `/`):** a greeting (`Greeting.tsx`: today's date, "Good morning, Ama" and,
  in the accent colour, "Here is what needs you today"), **Register distributor** and **Allocate
  stock**, then four figures (`AdminOverview.tsx`), each with a note that is amber when it needs
  action and green when not: lens powers running low
  (`GET /api/admin/stock/low`), allocations not confirmed (`GET /api/admin/allocations?status=pending`),
  distributors with overdue credit and how much (`GET /api/admin/credit?overdue=true`) and open
  referrals (`GET /api/admin/referrals?status=open`), each opening its section. Under them, the
  five referrals waiting longest and the five lowest stock lines, each with **View all**. Quality flags
  (#56), payouts due (#52) and the week's usage (#54) join once their endpoints exist. Admins never
  run screenings.

Both homes wait for every request before showing figures, so nothing reads "all clear" before the
server has answered; a failed request shows the error or offline state with **Try again**.

### Distributor app look

After the phone references in `inspirations/` (the `mob*` images):

- **Frame** (`DistributorShell`): a white pill with the distributor's initials and "Hi, Ama"
  (opens Profile), round white buttons for the sync status and a new customer, and at the bottom a
  floating white pill of round icon buttons; the current place is a filled teal circle. Names are
  read out by screen readers and shown as tooltips.
- **Shape and colour:** the soft colour wash behind everything; white cards with large corners
  (`--radius-sheet` 1.75rem, `--radius-card` 1.25rem in `apps/distributor/src/app/globals.css`),
  never borders; pill buttons (`--radius-button`) and plain white rounded fields
  (`--radius-field`, `--field-border`). The admin keeps squarer buttons and outlined fields.
- **Lists:** each row its own white rounded block, with an icon or initials circle on the left and
  a round arrow button on the right.
- **Pictures:** `public/images/*.svg` are placeholder illustrations (the screening card, the
  "Running out?" banner on Stock) until real photos are chosen. The service worker caches them.
- **Screening:** the distributor's screens sit on the wash with a round Stop button; the
  customer's test screens stay plain white (S-14).

## Distributor pages

### Stock (`/stock`, #108)

`apps/distributor/src/app/(app)/stock`, rules in `apps/distributor/src/lib/delivery.ts`,
`myStock.ts` and `stockRequest.ts`.

- **Deliveries to check** (D-23): allocations Eyecon sent that are still `pending`
  (`GET /api/distributor/allocations?status=pending`), first on the page because they block
  selling. Hidden when there are none.
- **Check delivery** opens `/stock?delivery=<id>` (#232), which takes over the page (one task
  per screen) from `GET /api/distributor/allocations/{id}`. The screen comes from the URL only,
  so a reload or the phone's Back button keeps it. A delivery already confirmed shows what
  arrived; another distributor's (`403`, X-01) or an unknown one says it can't be opened. The
  check itself: one field per lens power,
  filled in with the pairs sent, to change if fewer arrived (0 up to the pairs sent). A shortfall
  says "Eyecon will see this" (A-41). A `TopModal` asks once more, because confirming can't be
  undone: it moves the pairs into the distributor's stock and adds their cost to what they owe
  (A-21, A-60), then `POST /api/distributor/allocations/{id}/confirm`. The server's 422 messages
  show on their line; a missing unit cost, a `409` (confirmed before with other numbers) and no
  connection show a `TopModal`. With no connection the numbers stay filled in.
- **Your glasses** (D-22, D-25): every power held, with the total (`GET /api/distributor/stock`).
  Rows the server marks `low_stock` are tinted, with "Running low" or "None left".
- **Ask for more stock** (D-24): a lens power, 1 to 1000 pairs and an optional note
  (`POST /api/distributor/stock-requests`). With no connection nothing is sent: a `TopModal`
  says so and the form keeps what was typed. Queueing it to send later waits for the offline
  queue (#107).
- **Your requests**: your own, newest first, 50 per page (`GET /api/distributor/stock-requests`).
  Each opens in full at `/stock?request=<id>` (#232, `GET /api/distributor/stock-requests/{id}`).
- `lib/idParam.ts` reads a whole-number id from the URL (`?delivery=`, `?request=`,
  `?customer=` on `/test`); anything else is ignored, so a bad link never reaches the API.

The home's **Your stock** card reads the same two endpoints (`components/home/StockSummary.tsx`).

### What you owe (`/credit`, #110, #228)

`apps/distributor/src/app/(app)/credit`, types in `apps/distributor/src/lib/myCredit.ts`, opened
from **Profile → Your money**. One request: `GET /api/distributor/credit`, with loading, error
and offline states.

- **Balance** (D-41): the amount owed, then when to pay: "Late" in red when the next due date has
  passed (A-65), "Pay by …" while owing (A-64), "Paid up" at zero.
- **Deliveries to pay** (D-42): each delivery not yet fully paid, oldest due first, with what is
  left on it, its due date, what has been paid towards it, and "Late" once its day has passed.
  Hidden when nothing is owed.
- **Repayments** (D-43): cash Eyecon recorded, newest first. Read only: Eyecon records repayments
  when cash is handed over (A-62).

## Admin pages

### Stock (`/stock`, #95)

`apps/admin/src/app/(dashboard)/stock`, rules in `apps/admin/src/lib/stock.ts`.

- **Totals** (A-23): pairs in the store, with distributors and in all (`GET /api/admin/stock`).
- **Distributors low on stock** (A-25): `GET /api/admin/stock/low`.
- **Stock by lens power**: every stocked power, with zeros for those not yet received, so an
  alert level (A-24) can be set before the first delivery. "Change" edits it inline
  (`PUT /api/admin/stock/thresholds`); an empty field turns the alert off.
- **Receive stock** (A-18): one line per power, all or nothing (`POST /api/admin/stock/receipts`).
- **Stock requests** (D-24): what distributors asked for, newest first, paged
  (`GET /api/admin/stock-requests`). Read only; stock is sent with an allocation (#96).

- **Sent to distributors** (#96, A-20): allocations, newest first, paged, opening on **Not
  confirmed** (`GET /api/admin/allocations?status=`). The same list, for one distributor, is on
  their page. The date opens the allocation.
- **One allocation** (`/stock/allocations/<id>`, #232, `GET /api/admin/allocations/{id}`): who,
  when it was sent and confirmed, pay by, the note, and sent against arrived for each power. A
  line that arrived different is tinted red with the difference, and the page is badged
  "Different from sent" (A-41).
- **Send stock** (`/stock/allocate`, #96, A-19, A-61): an active distributor, one line per power
  (each option shows the pairs in the store), and the day they must pay by
  (`POST /api/admin/allocations`). Nothing leaves the store until they confirm; a line asking
  for more than is free shows the server's message on that line. From a distributor's page,
  `?distributor=<id>` chooses them and the form returns there.

- **Record a return** (`/stock/return`, #97, A-26): a distributor (deactivated ones too), the
  powers they hold with their counts, an optional note (`POST /api/admin/stock/returns`). The
  store goes up; what they owe goes down.
- **Write off** (`/stock/write-off`, #97, A-27): from Eyecon's store or a distributor, with a
  **required reason** (`POST /api/admin/stock/write-offs`). A red button, because it removes
  stock for good. Rules in `apps/admin/src/lib/stockAdjustments.ts`.
- Both open from `/stock` or the distributor's **Stock they hold** (`?distributor=<id>`, and the
  form returns there). Asking for more than is held shows the server's message on that line.

Every stock form (receive, send, return, write off) uses `StockLines` for its power lines.
`useDistributorOptions()` (`apps/admin/src/lib`) reads every page of distributors for pickers.

A delivery or a new alert level reloads the totals and the low-stock list.

### Regions (`/regions`, #94)

`apps/admin/src/app/(dashboard)/regions`, rules in `apps/admin/src/lib/regions.ts`.

- **List** (A-01): every region, sorted by name (`GET /api/admin/regions`).
- **Add a region**: name (unique) and an optional description (`POST /api/admin/regions`).
- **Edit** loads that region fresh (`GET /api/admin/regions/{id}`, #232), so the form never
  starts from a stale list, then opens the same form inside its row
  (`PATCH /api/admin/regions/{id}`); a blank description clears it. A region that has gone says
  so.
- A distributor's region is changed on their own page (#92).

### Distributors (`/distributors`, #92)

`apps/admin/src/app/(dashboard)/distributors`, rules in `apps/admin/src/lib/distributors.ts`.

- **List** (A-01): everyone, active and deactivated, sorted by name, 50 per page, with status
  (Active, Not trained, Deactivated), region, stock held and last activity
  (`GET /api/admin/distributors`). The name opens their page.
- **Register** (`/distributors/new`, A-02): name, Ghana phone, region, community and a 6-digit
  PIN (`POST /api/admin/distributors`). Needs at least one region. A modal repeats the PIN,
  because the admin hands it over in person, then opens the new distributor's page.
- **Detail** (`/distributors/<id>`): region and community, with **Change** to move them
  (`PATCH`, A-07); training date, registration and last activity; the stock they hold by lens
  power (`GET /api/admin/distributors/{id}/stock`, A-22). An unknown id says "Distributor not
  found".
- **Access** (#93), beside the details: **Record training** / **Correct date** (A-03; until it is
  set they cannot screen, A-04), **Reset PIN** (A-06, the new PIN typed in a confirmation, handed
  over in person) and **Deactivate** (A-05, a danger confirmation; there is no way back in the
  app). Each shows its result in a toast and reloads the distributor.

### Protocol (`/protocol`, #99)

`apps/admin/src/app/(dashboard)/protocol`, rules in `apps/admin/src/lib/protocol.ts`.

- **In use now** (A-13): the active version, who reviewed it and when; a warning when nothing
  is published (distributors cannot screen yet).
- **All versions** (A-14): newest first, badged Active, Replaced or Draft
  (`GET /api/admin/protocol-versions`). **New draft from …** copies the active version (or the
  newest) with the next minor number (`POST`) and opens it; hidden while a draft is open.
- **Draft editor** (`/protocol/<id>`, A-12): every value in sections (who is screened and the
  red-flag questions, starting power by age, reading levels, trial fit, distances and screen,
  quality flags). Each field shows its unit; level fields pick from the ladder. **Save draft**
  sends the whole version (`PUT`); the panel says when there are unsaved changes. Client
  checks only "filled in and a number"; every other rule is the server's, and its errors
  (`ladder.3.logmar`) show on the field.
- **Publish** (A-68): reviewer and review date are required (blocked here too), then a
  confirmation: every screening uses it at once and it never changes. Unsaved changes are
  saved first. A published version opens read only, with **New draft from this**.
- Field-by-field change history is in the audit log (Settings, #103).

### Credit (`/credit`, #98)

`apps/admin/src/app/(dashboard)/credit`, rules in `apps/admin/src/lib/credit.ts`. Money comes in
whole pesewas and shows as cedis (`@readerops/core/money`).

- **Totals**: owed in all, how many are overdue and what they owe.
- **Balances** (A-59, A-64, A-65): every distributor with what they owe, the next due date and
  a badge (Overdue, Owing, Paid up); **Everyone / Overdue only** (`GET /api/admin/credit`,
  `?overdue=true`). Overdue rows are tinted. The name opens their page at **Credit**.
- **On the distributor's page**: the balance, **Record a repayment** while they owe anything
  (amount in cedis, at most what they owe; paid on today or earlier; optional note, A-62, A-63,
  `POST …/repayments`) and the full history, newest first (A-67): stock received, returned and
  repayments, with amounts signed.

### Payouts (`/payouts`, #102)

`apps/admin/src/app/(dashboard)/payouts`, rules in `apps/admin/src/lib/payouts.ts`. **Sample
data for now**: the statements API (#51, #52) is not built, so `lib/payouts.ts` answers from
memory in the proposed shapes below, and the page says so. When the API exists, each function
there becomes one API call and the page stays the same.

- **Month**: the last 12 finished months, last month first (a month is paid after it ends).
- **Totals**: to pay (unpaid, verified commission only, A-48), paid, and held back (commission
  whose sale still has a quality flag to review; it is not paid this month).
- **Statements**: one per distributor with sales, amount and a badge (Unpaid, Paid, Nothing to
  pay). A table on wider screens, one card each on phones. A paid one shows the date and
  reference.
- **Download CSV** (A-50): name, phone and amount in cedis for the unpaid statements, for the
  payment provider. Names that start with `=`, `+`, `-` or `@` get a `'` in front, so a
  spreadsheet never runs them as a formula.
- **Mark as paid** (A-51): a dialog that names who and how much, then asks for the day paid
  (today or earlier) and the payment reference (required, up to 100 characters).

Proposed API for #51 and #52 (amounts in pesewas):

| Proposed endpoint | Returns |
| --- | --- |
| `GET /api/admin/statements?month=2026-11` | `{ data: [{ id, month, distributor: { id, full_name, phone }, verified_pesewas, pending_pesewas, sales_count, status: "unpaid" \| "paid", paid_on, payment_reference }] }` |
| `GET /api/admin/statements/csv?month=2026-11` | The CSV file: Distributor, Phone, Amount (GHS) |
| `POST /api/admin/statements/{id}/paid` with `{ paid_on, payment_reference }` | The updated statement |

### Analytics (`/analytics`, #113, #114, #116)

`apps/admin/src/app/(dashboard)/analytics`, helpers in `apps/admin/src/lib/usageMetrics.ts`
and `dprizeMetrics.ts`. Two views of the same period and region, switched at the top: **Usage**
(`GET /api/admin/metrics/usage`, A-29 to A-33) and **D-Prize report**
(`GET /api/admin/metrics/dprize`, A-34). See `docs/api.md` for what each number means. Counts
only, no names.

- **Filters**, shared by both views: Last 7, 30 (the default, as on the server) or 90 days,
  ending today, and a region (`All regions` by default). While new numbers load, the old ones
  stay, dimmed. Switching view starts that view fresh.
- **Usage tiles**: active distributors in the last 30 days (with the last 7 and how many are
  registered), screenings per distributor per day they screened, people screened (with new
  customers), the share of distributors who stopped screening, and pairs sold (first and
  second). The activity and attrition windows end on the last day, whatever the period.
- **Screenings per day**: bars drawn with plain elements, no chart library (one series, and it
  keeps the page small). Hover or tap a day for its screenings and distributors; "Show the
  numbers as a table" lists every day for screen readers and exact values.
- **D-Prize report**: a report sheet to copy from, one panel per group (delivery points;
  distributors trained and stopped; demand building; sales and referrals), each a list of
  labelled numbers. Near vision screenings show people by the server's outcome as one bar each,
  with count and share, in a fixed order. "Not scored" only shows when someone has it. The
  "stopped" line repeats the server's rule (`stopped_after_days`), so the number reads right.
- **Download CSV** (A-35), top right: the view, period and region on screen, as the server's
  `metric,value` file (`?format=csv`, see `docs/api.md`), fetched with `apiDownload` and saved
  as `usage-metrics-…` or `dprize-metrics-{from}-to-{to}.csv`. A toast says it downloaded, or
  why it failed.

### Quality flags (`/quality-flags`, #115)

`apps/admin/src/app/(dashboard)/quality-flags`, helpers in `apps/admin/src/lib/qualityFlags.ts`.
What the integrity checks raised (A-44, S-108 to S-116), from `GET /api/admin/quality-flags`,
and one screening in full (A-36) from `GET /api/admin/screenings/{id}`. A flag never changed a
result or blocked a sale, and there is no "reviewed" yet (server side).

- **Filters**: type (grouped "One screening" and "A distributor"), distributor, and From/To
  days. Changing one goes back to page 1. An end date before the start is shown on the field
  and not sent. 50 a page, newest first.
- **Each flag** has a plain name and a sentence built from its `detail` numbers, e.g. "Took 15
  s; the minimum is 20 s" (`describeFlag`). A type or number the page doesn't know yet still
  shows, as "Name: value", so nothing is hidden. The distributor links to their page; a flag
  about one screening has **Open screening**.
- **Screening detail** (`/quality-flags/screenings/{id}`, under Quality flags so the menu shows
  where you came from): a summary (the server's result next to what the phone showed, with a
  warning when they differ; distributor; customer's name, age and sex, never the phone (X-14);
  time taken; powers), its flags, the step timeline (when each step started and how long it
  took, in time order), then folded sections for conditions and calibration, health answers,
  trial powers and every symbol shown, with each answer marked right or wrong in words.

### Referrals (`/referrals`, #101)

`apps/admin/src/app/(dashboard)/referrals`, rules in `apps/admin/src/lib/referrals.ts`.

- **Open / Completed / Declined / Unreachable** (`GET /api/admin/referrals?status=`, 50 per
  page). Open referrals come longest waiting first (A-45), each badged "Waiting 9 days".
- Each card: the customer (phone is a `tel:` link; "Name deleted on request" after C-09), why
  the screening referred them in plain words (never a diagnosis, S-75), who screened them and
  who follows up ("Nobody yet" in amber).
- **Assign / Reassign** (A-46): an active distributor (`PUT …/assignee`).
- **Close referral** (A-47): a confirmation with how it ended (completed, declined,
  unreachable) and an optional note (`POST …/close`). A closed referral is final; if someone
  closed it meanwhile (`409`), the list reloads.
- The customer's name opens **one referral** (`/referrals/<id>`, #232,
  `GET /api/admin/referrals/{id}`): the same card and actions, and **Personal data** (C-09).
  **Delete personal data** asks first in a danger `TopModal`, because it can't be undone, then
  `DELETE /api/admin/customers/{id}/personal-data`. Only the name and phone go; screenings and
  referrals stay. The referral page is the only admin screen that shows a customer, so this is
  where a customer's request is handled.

### Settings (`/settings`)

`apps/admin/src/app/(dashboard)/settings`.

- **Prices and commission** (#100, A-15 to A-17, A-59): selling price, commission per sale,
  commission on a second pair and unit cost, typed in cedis and sent as whole pesewas
  (`GET`/`PUT /api/admin/price-settings`, rules in `apps/admin/src/lib/priceSettings.ts`). All
  four are required. Empty until first set: there are no defaults (Q-05, Q-06). Shows when they
  last changed; the history of changes is in the audit log.
- **Admins** (#103, A-52, A-53): everyone with admin access, badged Invited or Active, with
  **Remove** for everyone but you (a danger confirmation; `DELETE /api/admin/admins/{id}`), and
  **Invite an admin** below, which reloads the list.
- **SMS messages** (#103, A-57): the six texts, each with when it is sent and whether it is the
  default. **Edit** opens it in place, with the placeholders it may use and a live count
  ("120 of 306 characters, 1 SMS"). Checks match the server: not empty, at most 306
  characters, only that template's placeholders (`PUT /api/admin/sms-templates/{key}`).
- **Audit log** (`/settings/audit-log`, #103, A-55, A-56): search by who (admins and
  distributors), what they did (added, changed, removed) and a date range; filters apply on
  **Search**. Newest first, 50 per page, each change listed field by field
  ("Name: Kumasi → Kumasi North"). Read only. Rules in `apps/admin/src/lib/auditLog.ts`.
- **SMS log** (`/settings/sms-messages`, #232, A-58): every SMS sent, newest first, 50 per page
  (`GET /api/admin/sms-messages`), filtered by message and status as soon as one is chosen.
  Distributors show by name and customers by their ReaderOps number; phone numbers are never
  shown (X-14). Read only. Rules in `apps/admin/src/lib/smsMessages.ts`.

## Auth (`packages/core/src/auth.ts`)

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
- **Session lifecycle (#84):**
  - **Kept on the device** (`localStorage`, key `readerops-auth`) and refreshed by Supabase
    before the 1-hour access token expires, while online.
  - **Offline (D-03):** Supabase cannot refresh, so it reports "no session" once the hour is
    up. `getSession()` then uses the saved session for up to `OFFLINE_SESSION_DAYS` (7) days
    since its last refresh (`packages/core/src/offlineSession.ts`), so a distributor stays signed
    in in the field. Only a **network** failure counts: a token Supabase rejects signs them out.
    Back online, the token refreshes normally; the server never accepts an expired token.
  - **After sign-in:** each sign-in screen sends the person to their side, from `/api/me`
    (#82, #83). **Sign out:** the admin menu (#87) and the distributor's Profile tab (`/profile`,
    in the bottom navigation, which also opens Earnings). Both use
    `signOut()`, which works offline and only ends this device's session.
- **Phone logins:** a phone becomes the internal login `233241234567@phone.readerops.invalid`
  (`packages/core/src/phone.ts`); see `docs/auth.md` > Distributor sign-in. `phoneFromLoginEmail()`
  reads it back, so the Profile page shows the distributor's number without asking the server.
- Route guards (#86, #89) should check `getSession()` first (offline-safe), then `getUser()`
  for the role.

## Near vision screening (`apps/distributor/src/screening`, #67)

The whole screening runs on the phone at `/test`, for a signed-in distributor. It starts by
choosing one of their customers (#105), kept in the URL as `/test?customer=42`; a reload carries
on at the step it was on (`screening/checkpoint.ts`). It records raw answers only and works out a
**provisional** outcome ("Pending check"). The end screen sends it to the server, whose outcome
replaces the phone's (S-105, see "Connected to the server" below).

### Connected to the server (#106)

- **Protocol** (A-13, `activeProtocol.ts`): `/test` uses the protocol saved on the phone at once,
  then downloads the active one (`GET /api/protocol/active`) and saves it in `localStorage` for
  offline use. A run keeps the protocol it started with; the next run uses a newer one. With
  nothing saved and no answer from the server (first use offline), it falls back to the built-in
  v1.0.0 (`DEFAULT_PROTOCOL`), the same values the server was seeded with. `ageGate` is a
  phone-only testing switch and keeps its built-in value.
- **Sending** (S-93, `useSubmission.ts`, body in `submission.ts`): the end screen saves the
  screening in IndexedDB, then sends it (`POST /api/distributor/screenings`). Sending again is
  safe (the idempotency key, S-106), so **Send again** appears when it failed or there was no
  connection. A customer typed in offline has no server id, so the screening stays on the phone
  until offline sync (#107). The server's result is saved on the record (`serverResult`).
- **The server's outcome** (S-73, S-105): "Pending check" becomes "Checked by the server" and the
  outcome, reason and words for the customer follow the server. When the server's outcome differs
  from the phone's, a `TopModal` says so.
- **Distance symbols** go with `level_index: null` (S-36: the distance check is one size, not a
  ladder level), which the server stores as no level (#210).
- **Leaving:** the end screen offers **Start a new screening** and **Back to home**. Both throw
  the finished run away (Next.js keeps `/test` alive after leaving it), and neither loses the
  screening: it is already saved on the phone, and a send still in progress carries on.

### The step contract (#68)

`ScreeningFlow.tsx` runs the steps in order. Each step is a client component that receives
`StepProps` (`flow.ts`) and nothing else:

| Prop | What it is for |
| --- | --- |
| `protocol` | Every number the screening uses (the server's active protocol, `protocol.ts` for the shape): ladder, thresholds, distances, age table, red flags. Never hard-code one in a step |
| `record` | The screening so far (`types.ts` > `ScreeningRecord`) |
| `update(patch)` | Merge fields into the record |
| `addSymbols(records)` | Append raw symbol answers; sequence numbers are assigned here |
| `calibration`, `setCalibration` | The phone's bank-card calibration (S-01 to S-09) |
| `next()` | Go to the next step |
| `end(outcome, reason)` | Stop with a provisional outcome (BUY, REFER, BLOCKED, NO_CORRECTION_NEEDED, INCOMPLETE) |
| `step`, `totalSteps` | For the "Step 3 of 9" indicator (S-17) |

**Add or reorder a step:** write it in `steps/` against `StepProps`, then add it to the `STEPS`
list in `ScreeningFlow.tsx`. A step owns its own sub-screens (e.g. handover → string check →
practice → ladder in `NearStep`) with local state.

**Order** (Test protocol §2): customer → calibration → setup → health history → distance check
→ near test → result → trial fit → aftercare.

### Building blocks

- `SymbolRun`: shows N symbols of one size, one at a time, with a 250 ms blank between them
  (S-51); answers by **swipe only** (keyboard arrows also work); "I can't see it"; restarts the
  level if the app loses focus (S-16); never shows whether an answer was right (S-49).
- `Optotype` + `optotype.ts`: the tumbling E at an exact physical size (S-53 to S-58), with the
  ISO 8596 white field around it.
- `ladder.ts`: the near acuity ladder as a pure, tested state machine (S-59 to S-67).
- `records.ts`: saves each finished screening in IndexedDB (S-70); the end screen exports them
  as JSON.

### Decisions that differ from the requirements

| Requirement | What the screening does | Why |
| --- | --- | --- |
| S-21, S-22 age gate | Off (`protocol.ageGate: false`) | So testers of any age can run it; must be on before real screening |
| S-78 age outside the table | Uses the nearest row | Same reason |
| S-45 arrow buttons | **Swipe only**, plus keyboard arrows | Team decision; update S-45/S-46 in the requirements |
| S-52 / A-81 unseen timeout | None: a symbol stays until answered | Team decision; answers Q-47 |
| S-29 one eye at a time | Distance check with **both eyes** together | Team decision (Test protocol §2) |
| S-79 stock check | Every power counts as in stock | No stock endpoint yet (#106) |
| S-15 ambient light | Recorded as "unknown" | Browsers do not expose the light sensor |
| Render floor (Q-41) | 3 device px | Open question; the protocol doc says 6 CSS px |
## CAPTCHA (`@readerops/ui/Turnstile`, #151)

Both sign-in screens can carry a Cloudflare Turnstile token, which Supabase checks when its
CAPTCHA protection is on, so automated password guessing is refused.

- **Optional per app:** the widget appears only when `NEXT_PUBLIC_TURNSTILE_SITE_KEY` is set in
  that app's `.env.local`. Leave it empty and sign-in works without CAPTCHA.
- **It must be set wherever Supabase has CAPTCHA on** (Authentication > Attack Protection, or
  `[auth.captcha]` in `server/supabase/config.toml` locally, #16). Once Supabase requires it,
  every sign-in without a token is refused. Turn both on together.
- **Test keys** (local work, no Cloudflare account): site key `1x00000000000000000000AA` always
  passes, `2x00000000000000000000AB` always fails. Supabase's matching test secret is
  `1x0000000000000000000000000000000AA`. The secret goes only into Supabase, never into an app.
- "Interaction only": most people never see a puzzle. Each token works once, so the form asks
  for a new one after every failed attempt. If the check cannot load (often offline: sign-in
  needs a connection anyway), it says so and offers **Try again**.
- Failures, in `TopModal`: "Security check failed" (Supabase refused the token) and "Security
  check not finished" (Sign in tapped before the check finished).

## Route guards

**Admin pages (every admin-app page, #86):** `AdminGuard` in `app/(admin)/layout.tsx` shows a page only to a
signed-in, active admin. It uses `checkRoleAccess("admin")` from `packages/core/src/roleAccess.ts`:

| Who                                                 | What they see                                                     |
| --------------------------------------------------- | ----------------------------------------------------------------- |
| Signed out, or an expired token (401)               | Sent to `/sign-in?next=<page>` (admin app)                              |
| Active admin                                        | The page                                                          |
| Distributor                                         | 403 "This page is for admins", with **Go to the distributor app** |
| Deactivated or missing profile (403 from `/api/me`) | "Your account is turned off", with **Sign out**                   |
| Server unreachable                                  | "Cannot connect", with **Try again** (admin works online only)    |
| While checking                                      | "Loading…" (admin content never flashes)                          |

- The guard is for screens only. The real protection is the API: every `/api/admin/*` request
  checks the role on the server, and admin pages hold no data of their own.
- `/sign-in` (admin app) (#82) lives in the `(auth)` route group, outside the guard, so it never
  redirects to itself. It signs in with `signInAdmin`, then returns the admin to `next` only if
  `safeAdminNext` (`apps/admin/src/lib/adminSignIn.ts`) says it is a page on this site, so a crafted
  link cannot forward them elsewhere. Field mistakes show next to the field; sign-in failures
  (wrong details, account turned off, too many tries, no connection) show in `TopModal`. No
  second-factor step yet: MFA is off and out of scope (docs/auth.md, A-54).
  **Distributor pages (every distributor-app page, #89):** `DistributorGuard` in `app/(distributor)/layout.tsx` shows a
  page only to a signed-in, active distributor, using `checkRoleAccess("distributor")`. What it does
  for each case is decided by `distributorGuardDecision` (`apps/distributor/src/lib/distributorSignIn.ts`, tested):

| Who                                                    | What they see                                                           |
| ------------------------------------------------------ | ----------------------------------------------------------------------- |
| Signed out, or an expired token (401)                  | Sent to `/sign-in?next=<page>` (distributor app), and back to that page after         |
| Active distributor                                     | The page                                                                |
| Signed in on this phone, but the server is unreachable | **The page.** The distributor app works offline (D-03, D-36)            |
| Admin                                                  | 403 "This page is for distributors", with **Go to the admin dashboard** |
| Deactivated or missing profile (403 from `/api/me`)    | "Your account is turned off", with **Sign out** (A-05)                  |
| While checking                                         | "Loading…" (distributor content never flashes)                          |

- The one deliberate difference from the admin guard is the offline row: admin pages need the
  server, distributor pages must not. The server still checks role and ownership on every
  `/api/distributor/*` request once the phone reconnects.
- The header and offline banner stay visible in every state; they show nothing personal.

**Distributor sign-in (`/sign-in` (distributor app), #83):** phone + PIN, built like the admin sign-in.

- Both fields open the number keypad (`type="tel"`, and `inputMode="numeric"` on the PIN,
  which keeps only 6 digits whatever is typed or pasted). Any common Ghana form works:
  `024 123 4567`, `+233 24 123 4567`, `0241234567`.
- Field mistakes show next to the field; sign-in failures show in `TopModal`: wrong phone or
  PIN (with "ask Eyecon to reset it", since there is no self-service reset), account turned off
  (A-05), too many tries (X-11), no connection.
- After Supabase accepts the PIN, the profile is checked with `checkRoleAccess("distributor")`:
  a distributor goes to `next` if `safeDistributorNext` (`apps/distributor/src/lib/distributorSignIn.ts`) says it
  is a page on this site, otherwise `/`; an admin goes to the admin app (`adminAppUrl()`); a turned-off profile is
  signed out again with the "turned off" message. If the API is unreachable they still go in:
  the distributor app works offline.
- Both sign-ins check `next` with `safeNext` (`packages/core/src/safeNext.ts`).

## Admin frame (`apps/admin/src/components/admin`, #87)

Every admin page sits inside `AdminShell`, which `AdminGuard` renders only for a signed-in admin
(everyone else sees the guard's message under a plain header, with no admin menu).

| Width                                | Navigation                                                                   |
| ------------------------------------ | ---------------------------------------------------------------------------- |
| 1024px and up                        | Sidebar, always visible                                                      |
| Below 1024px (phones, 768px tablets) | Top bar with a labelled **Menu** button that opens the same menu in a drawer |

- **Look:** a faint colour wash (`color-wash`: aqua, apricot and lavender over the mist canvas
  #f3f8f8) behind frosted glass panels (`rounded-sheet glass`), separated by space, never by
  borders or shadows. The sidebar is a floating deep-teal panel (`bg-accent-deep`) with white
  text; the current page is a white tile. The top bar is glass too, stays on top while the page
  scrolls and says where you are ("Admin / Stock"). Buttons are softly squared
  (`rounded-control`), not pills. Scrollbars are thin with a transparent track (`tokens.css`).
- **Colours:** the teal family (accent, deep, tint) plus three complements in `tokens.css`, for
  washes, figure icons and charts, never body text on white: aqua (#5fbfb3), apricot (#e8935a)
  and lavender (#8b97e8), each with a `-tint`.
- **Tables** (`apps/admin/src/app/globals.css`): a tinted header row with rounded ends, roomy
  rows split by a faint line, and a teal highlight under the pointer.
- **Page blocks** (`components/admin/Page.tsx`), so every page reads the same way:
  - `PageHeader`: the section's icon on an accent tile, the title, one sentence on what the page
    is for, and its actions (the main one filled, the rest white).
  - `Figures`: the page's numbers in a row; the first is the lead figure on deep teal.
  - `Panel`: one white panel per section with its title, an optional count chip and action
    inside. Rows inside a panel are a lighter glass (`rounded-card bg-surface/70`).
- `useAdminUser()` gives pages inside the shell the signed-in admin (the dashboard greets them).

- **Sections** come from `adminSections.ts`: title and Lucide icon. `ADMIN_MENU_GROUPS` groups
  them (People; Stock and money; Programme), with Dashboard at the top and Settings at the
  bottom. Add a section there and it appears in the menu and the dashboard links; give it its
  own page at `app/(dashboard)/<section>/page.tsx` (every section has one since #113, so the
  "Coming soon" placeholder route is gone).
- **Drawer:** a native `<dialog>` opened with `showModal()`, so the browser keeps focus inside,
  makes the page behind it inert, closes on Escape or the Android back gesture, and returns focus
  to the Menu button. It also closes when a page is chosen or the dimmed area is tapped.
- The current page has `aria-current="page"`. The signed-in admin's name and initials sit at the
  top of the menu; Settings and **Sign out** at the bottom.
- Icons: [Lucide](https://lucide.dev) (`lucide-react`). Next.js already optimises its imports,
  so only the icons used are bundled.
