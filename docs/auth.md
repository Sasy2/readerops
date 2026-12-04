# Auth

How people sign in and how the API knows who they are. Kept deliberately minimal.

## Sign-in

- **Admins sign in with email + password**; **distributors sign in with phone + PIN**
  (a 6-digit PIN: Supabase passwords are at least 6 characters). Both go through Supabase
  Auth password sign-in; see "Distributor sign-in" below for how a phone becomes a login.
- **The client talks to Supabase directly** (`signInWithPassword`, in `packages/core/src/auth.ts`).
  Laravel never sees a password or PIN and has no login or logout endpoint.
- **Only admins create accounts.** Public sign-up is turned off in Supabase. An admin
  endpoint in Laravel creates the user through the Supabase Admin API (see below).

## Distributor sign-in: phone + PIN

Supabase can sign in by phone + password only with a paid SMS provider configured, even if
no SMS is ever sent. So a distributor's Supabase account uses an **internal login email built
from their phone number**, and their **PIN is the password**:

| Step | Example |
| --- | --- |
| Phone as typed | `024 123 4567` (also `+233 24 123 4567`, `233241234567`) |
| Normalised (E.164) | `+233241234567` |
| Login email | `233241234567@phone.readerops.invalid` |

- The `.invalid` top-level domain is reserved (RFC 2606) and can never receive mail, and the
  account is created already confirmed, so **no email is ever sent**.
- **Client and server must build the login email the same way.** The client does it in
  `packages/core/src/phone.ts`. When an admin registers a distributor, the server should take the
  phone number and build this email itself, then call `createDistributorLogin` with it, so
  admins never type the internal email.
- A forgotten PIN is reset by an admin (`resetPassword`, #93). There is no self-service
  recovery: there is no email to send it to.

## Request flow

```text
1. Client  ── email + password ─────────────────────▶  Supabase Auth
2. Client  ◀── access token (1 h) + refresh token ───  Supabase Auth
3. Client  ── GET /api/... + Authorization: Bearer <access token> ──▶  Laravel
4. Laravel:  verify the token → load the profile → check role and status → respond
```

The Supabase client library stores the session and refreshes the access token before it
expires. The client sends the current access token with every API request.

## How Laravel verifies a token

The `auth.supabase` middleware (#11) checks every protected request:

| Check | Rule |
| --- | --- |
| Signature | ES256, against Supabase's public keys from `SUPABASE_URL/auth/v1/.well-known/jwks.json` (cached; refetched when a token has an unknown `kid`) |
| Expiry | `exp` is in the future |
| Audience | `aud` is `authenticated` |
| Issuer | `iss` is `SUPABASE_URL/auth/v1` |
| Expiry present | A token without `exp` is refused |
| User | `sub` (the Supabase user id) has a `profiles` row, otherwise `403` |
| Status | The profile is `active`, otherwise `403` |

A missing, malformed or invalid token gets `401`. Laravel holds **no signing secret**: it
only uses public keys. Local Supabase (Docker) and Supabase cloud both sign with ES256 and
publish their keys the same way, so the same code works in both.

**Public keys:** fetched from Supabase and cached for an hour. A token signed with a key id
the cache doesn't know (Supabase rotated its keys) triggers one refetch, at most once a
minute, so made-up key ids can't make Laravel hammer Supabase. A token that is not a JWT,
or names no key, is refused before any network call. If the keys can't be fetched, the
API answers `503`.

**Code:** `App\Auth\SupabaseTokenVerifier` (the checks) and
`App\Http\Middleware\AuthenticateWithSupabase` (`auth.supabase`: token, profile, status).
On success `$request->user()` is the `Profile`, and the rate limit counts per user (#6).

## Roles

Roles live in the **`profiles` table** (#10), not in the token:

| Column | Meaning |
| --- | --- |
| `id` | uuid, the Supabase user id (`sub` in the token) |
| `role` | `admin`, `distributor` or `reviewer` |
| `full_name`, `phone` | Contact details (never logged) |
| `status` | `active` or `deactivated` |

Because the profile is read on every request, changing a role or deactivating someone
takes effect on their next request, not when their token expires.

## Where endpoints go, and who can call them

| Area | File | URL | Who |
| --- | --- | --- | --- |
| Public | `server/routes/api.php` (top block) | `/api/health` | anyone (listed in `ApiRouteProtectionTest`) |
| Any signed-in user | `server/routes/api.php` (inside `auth.supabase`) | e.g. `/api/me` | any active profile |
| Admin | `server/routes/api/admin.php` | `/api/admin/*` | active admins (`role:admin`) |
| Distributor | `server/routes/api/distributor.php` | `/api/distributor/*` | active distributors (`role:distributor`) |

The files are already wrapped in `auth.supabase` and their role, so a new route there needs
no auth middleware of its own. Swagger can't see middleware, so give the controller method
`@throws AuthenticationException` (401) and `@throws AuthorizationException` (403) in its
PHPDoc so the docs list those responses. See `MeController`. A wrong role gets `403`. `ApiRouteProtectionTest` fails CI if
an `/api` route has no sign-in check, or an admin or distributor route has no role check.

**Ownership:** a distributor only ever sees their own data (X-01). A model that belongs to a
distributor has a `distributor_id` column, and its policy extends
`App\Policies\DistributorOwnedPolicy`:

- a distributor may `view` and `update` only records with their own `distributor_id`;
- an admin may `view` any record, and changes one only through an admin endpoint built for it.

Every distributor endpoint that loads a record calls `Gate::authorize('view', $record)` (or
`update`). Lists must filter by `distributor_id` in the query, because a policy checks one
record at a time.

## Creating and managing accounts

Only Laravel talks to the Supabase Admin API, using `SUPABASE_SERVICE_ROLE_KEY` from
`server/.env`. That key **never** goes to the client (#14).

`App\Auth\SupabaseAuthService` does this. Admin endpoints call it; nothing else talks to
the Admin API.

| Method | Supabase Admin API | Profile |
| --- | --- | --- |
| `createDistributorPhoneLogin($phone, $pin, $fullName)` | Create the user with the **login email built from the phone** (`233241234567@phone.readerops.invalid`, `App\Auth\GhanaPhone`) and the 6-digit PIN as password, already confirmed | Insert an active distributor profile with the phone as `+233XXXXXXXXX`; if that fails, delete the Supabase user again |
| `createDistributorLogin($email, $password, $fullName, $phone)` | Create the user with email + password, email already confirmed (no email is sent) | Insert an active distributor profile; if that fails, delete the Supabase user again |
| `resetPassword($userId, $password)` | Update the user's password | — |
| `inviteAdmin($email, $fullName)` | Invite the user: Supabase emails a link to set a password | Insert an active admin profile (a re-invite keeps the existing one); if that fails, delete the Supabase user again |
| `findLogin($userId)` | Read the user's email and whether they have signed in yet (an invited admin has not); a missing user gives an empty login | — |
| `disable($userId)` | Ban the user for 100 years (no new sign-ins or refreshes) | First set `status = deactivated`, which blocks the user's current tokens at once |

**Distributors sign in with phone + PIN or with a real email + password**: the admin chooses
when registering them. For a phone login, the server builds the login email from the phone
itself, so admins never type it. `App\Auth\GhanaPhone` (server) and
`packages/core/src/phone.ts` (client) **must build exactly the same email**; `GhanaPhoneTest`
uses the client's test cases. A phone that already has a login gets `isEmailTaken()`. For
phone fields, validate with `['required', 'string', new App\Rules\GhanaPhoneNumber]` and a
PIN with `['required', 'digits:6']`.

Failures throw `App\Auth\SupabaseAdminException`, which carries the HTTP status and
Supabase's error code but never the response body (it can contain the email):
`isEmailTaken()`, `isWeakPassword()`, `isUserNotFound()`. An endpoint turns these into a
`422` on the right field. If Supabase can't be reached, the API answers `503`.

**Invited admins** get an email whose link opens the client at `site_url`
(`http://127.0.0.1:3000` locally; the cloud dashboard's URL configuration later). The client
needs a page there that lets them set their password (`supabase.auth.updateUser`). That's
UI work. Locally, the emails land in Mailpit at <http://127.0.0.1:54324>.

**Sign-up is off**, so nobody can create their own account:

- **Local:** `[auth] enable_signup = false` in `server/supabase/config.toml`. Leave
  `[auth.email] enable_signup = true`: in the local CLI that switch turns email sign-in
  itself on or off.
- **Cloud:** Dashboard > Authentication > Sign In / Providers > turn off **Allow new users
  to sign up**. Leave the Email provider on.

## Offline

The first sign-in on a device needs a connection. After that the client keeps the session
and works offline, queueing writes. When back online, it refreshes the token and sends
the queue. The server always attributes queued records to the user in the token, never to
a user id inside the record.

## Not in scope for now

- **Admin second factor (A-54):** stretch goal. Supabase supports TOTP; admin routes
  would then require `aal2` in the token.
- **Lockout after 5 failed sign-ins (#16, X-11):** sign-in goes straight to Supabase, so
  this relies on Supabase's own sign-in rate limits. #16 checks whether that is enough.

## Settings

| Where | Setting |
| --- | --- |
| `server/.env` | `SUPABASE_URL`, `SUPABASE_SERVICE_ROLE_KEY` |
| `apps/distributor/.env.local`, `apps/admin/.env.local` | `NEXT_PUBLIC_SUPABASE_URL`, `NEXT_PUBLIC_SUPABASE_ANON_KEY` |
| Supabase (`server/supabase/config.toml` locally; Authentication settings in the cloud dashboard) | Sign-up off (see above); minimum password length 6 |
