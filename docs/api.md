# API reference

The live, always-current reference is the Swagger UI generated from the code: run the
server and open `/docs/api` (see README > API docs). The table below is the plan;
Swagger shows what is built.

| Method | Path | Role | Purpose |
| --- | --- | --- | --- |
| GET | `/api/health` | none | Server up and database reachable (`200` ok / `503` degraded) |
| GET | `/api/me` | any signed-in user | Who is signed in: see below |
| POST | `/api/admin/admins` | admin | Invite an admin by email: see below |
| DELETE | `/api/admin/admins/{id}` | admin | Remove an admin: see below |
| GET | `/api/admin/audit-logs` | admin | Search the audit log: see below |
| GET | `/api/protocol/active` | admin, distributor | The protocol screenings run under now: see below |
| GET | `/api/admin/protocol-versions` | admin | Every protocol version, the change history: see below |
| POST | `/api/admin/protocol-versions` | admin | Create a draft: see below |
| GET | `/api/admin/protocol-versions/{id}` | admin | One version |
| PUT | `/api/admin/protocol-versions/{id}` | admin | Edit a draft: see below |
| POST | `/api/admin/protocol-versions/{id}/publish` | admin | Publish with a reviewer, making it active: see below |
| GET | `/api/admin/price-settings` | admin | Prices, commission and unit cost: see below |
| PUT | `/api/admin/price-settings` | admin | Change them (audited): see below |

### GET /api/me

The signed-in user, so the client knows which screens to show. Needs
`Authorization: Bearer <Supabase access token>`.

```json
{
  "data": {
    "id": "e6253f9f-0cab-46f7-bf66-616d8f21809e",
    "full_name": "Kofi Asante",
    "role": "distributor",
    "status": "active",
    "region": null,
    "community": null
  }
}
```

- `role` is `admin`, `distributor` or `reviewer`, and `status` is `active` (a `deactivated`
  account gets `403` instead).
- `region` and `community` are only present for a distributor. They are `null` until
  regions exist (#19, #20).
- The phone number is never returned.
- `401` without a valid token, `403` for a deactivated account or a user with no profile
  (error shape below).

### POST /api/admin/admins

Invite an admin. Body: `{ "email": "esi@example.test", "full_name": "Esi Owusu" }`.
Supabase emails them a link to set their password, and they become an active admin.

- `201` with `{ "data": { "id", "full_name", "role": "admin", "status": "active" } }`.
- Inviting someone who hasn't accepted yet sends the email again (`201`, same `id`).
- `422` with `details.email` when the email is invalid or already has an account.

### DELETE /api/admin/admins/{id}

Remove an admin: their profile is deactivated and their Supabase login banned, so their
access ends at once, even with a token that hasn't expired.

- `204` when removed. Removing an admin again is fine.
- `404` when `{id}` isn't an admin account (distributors are removed elsewhere).
- `409` (`code: conflict`) when an admin tries to remove themselves.

### GET /api/admin/audit-logs

Every create, update and delete of an audited record, newest first, 50 per page
(`?page=2`). Optional filters (A-55):

| Query | Example | Meaning |
| --- | --- | --- |
| `user_id` | `e6253f9f-…` | Changes made by this user |
| `action` | `updated` | `created`, `updated` or `deleted` |
| `from` | `2026-12-01` | On or after this day |
| `to` | `2026-12-02` | On or before this day (whole day included) |

```json
{
  "data": [
    {
      "id": 42,
      "user_id": "e6253f9f-0cab-46f7-bf66-616d8f21809e",
      "action": "updated",
      "entity_type": "regions",
      "entity_id": "7",
      "old_values": { "name": "Kumasi" },
      "new_values": { "name": "Kumasi North" },
      "created_at": "2026-12-02T09:15:00.000000Z"
    }
  ],
  "links": { "…": "…" },
  "meta": { "current_page": 1, "per_page": 50, "total": 1, "…": "…" }
}
```

- `user_id` is `null` for changes made by the system. `old_values` is `null` for
  `created`, `new_values` is `null` for `deleted`; on `updated` both hold only the
  changed fields.
- `422` with `details` for a filter that isn't valid (`to` before `from`, unknown action).
- The log is read only: there is no endpoint to edit or delete an entry (A-56).

### GET /api/protocol/active

The protocol screenings run under now (A-13): every number the screening uses. The phone
reads it before screening and records `version` with each screening; the server scores
with the same version. Both admins and distributors may call it.
### GET /api/admin/price-settings

The money values sales, commission and stock credit use (A-15, A-16, A-17, A-59).

```json
{
  "data": {
    "id": 2,
    "version": "1.0.0",
    "status": "published",
    "is_active": true,
    "min_age": 35,
    "age_to_power": [{ "from": 35, "to": 45, "power": 1.0 }, "…"],
    "red_flags": ["Do you have diabetes?", "…"],
    "min_screening_ms": 20000,
    "ladder": [{ "n": "N64", "logmar": 1.3 }, "…", { "n": "N3.2", "logmar": 0.0 }],
    "symbols_per_level": 5,
    "pass_mark": 3,
    "impairment_logmar": 0.27,
    "near_distance_mm": 400,
    "test_field_margin_deg": 0.5,
    "start_level_index": 4,
    "min_stroke_px": 3.0,
    "distance_check_mm": 3000,
    "distance_check_logmar": 0.18,
    "power_min": 1.0,
    "power_max": 3.0,
    "fit_check_level_index": 8,
    "min_answer_ms": 300,
    "plausible_px_per_mm_min": 2.0,
    "plausible_px_per_mm_max": 25.0,
    "practice_level_index": 0,
    "practice_symbols": 3,
    "practice_pass_mark": 2,
    "reviewer_name": "Ama Mensah",
    "reviewed_on": "2026-12-01",
    "published_at": "2026-12-04T10:00:00.000000Z",
    "created_at": "2026-12-03T09:00:00.000000Z",
    "retail_price_pesewas": 5000,
    "sale_commission_pesewas": 1000,
    "second_pair_commission_pesewas": 500,
    "unit_cost_pesewas": 2500,
    "updated_at": "2026-12-04T10:00:00.000000Z"
  }
}
```

| Field | Requirement | Meaning |
| --- | --- | --- |
| `min_age` | A-08 | Youngest customer screened, in years (Q-02 is open: 35 or 40) |
| `age_to_power` | A-09 | Starting lens power (dioptres) by age (years), rows in age order |
| `red_flags` | A-10 | The red-flag questions, in the order they are asked |
| `min_screening_ms` | A-11 | A screening faster than this is flagged |
| `ladder` | A-69 | Levels from the largest symbol to the smallest; `*_index` fields point into it |
| `symbols_per_level`, `pass_mark` | A-70, A-71 | Symbols per level, correct answers to pass it |
| `impairment_logmar` | A-72 | A result worse (higher) than this is impaired |
| `near_distance_mm` | A-73 | Test distance |
| `test_field_margin_deg` | ISO 8596 | Plain white field beyond the symbol |
| `start_level_index` | A-74 | First level shown |
| `min_stroke_px` | A-75 | Thinnest stroke in device pixels; refuse a device below it (Q-41 is open) |
| `distance_check_mm`, `distance_check_logmar` | A-76, A-77 | The distance check |
| `power_min`, `power_max` | A-78 | Lens powers a trial fit may use, in dioptres |
| `fit_check_level_index` | A-79 | The level the fit must reach (N10) |
| `min_answer_ms` | A-80 | An answer faster than this is flagged |
| `plausible_px_per_mm_*` | A-82 | Believable calibration range, in CSS px per mm |
| `practice_*` | S-42, S-44 | The practice round: level, symbols, pass mark |

- `404` (`code: not_found`) until a version has been published. The seeded v1.0.0 is a
  draft (see below), so a new database has no active protocol until an admin publishes it.
- The active version is the one **published last**, so there is always exactly one once
  anything is published. Publishing a new version switches every screening to it at once.
- `published_by` (the admin's user id) is only in admin responses.

### GET /api/admin/protocol-versions

The change history (A-14): every version, drafts included, newest first, in the shape
above. `is_active` is `true` on exactly one of them. `reviewer_name`, `reviewed_on` and
`published_at` are `null` on a draft. Each field-by-field change is in the audit log
(`GET /api/admin/audit-logs`, `entity_type: protocol_versions`).

### POST /api/admin/protocol-versions

Create a draft (A-12). Send the **whole** protocol: every field in the table above plus a
new `version` (`1.1.0`, unique). The easiest start is the body of `GET /api/protocol/active`
with your changes. Returns `201` with the draft. A draft is never used by a screening.

`422` with `details` when a value would stop the screening from running, for example:

- a ladder level not smaller (lower logMAR) than the one before (`ladder.3.logmar`)
- an `*_index` outside the ladder, or `pass_mark` above `symbols_per_level`
- age rows out of order or overlapping, or a power outside `power_min` to `power_max`
- a lens power that is not a multiple of 0.25, or `min_age` under 18 (S-21)

The checks don't choose clinical values: that is the reviewer's job when publishing.

### PUT /api/admin/protocol-versions/{id}

Edit a draft: same body and rules as the POST, returns `200`. A published version never
changes (A-68): editing one is `409` (`code: conflict`). Make a new draft instead. The
database refuses the change too, for any query.

### POST /api/admin/protocol-versions/{id}/publish

Publish a draft (A-68). Body: `{ "reviewer_name": "Ama Mensah", "reviewed_on": "2026-12-01" }`.

- `200` with the version, now `published` and `is_active: true`. It is the active version
  for every screening from now on, and it is frozen.
- `422` without `reviewer_name` or `reviewed_on`, or with a review date in the future.
- `409` when the version is already published.
- There is no endpoint to delete a version: screenings record the version they ran under.

**Seeded v1.0.0.** `php artisan db:seed` (or `--class=ProtocolVersionSeeder`) adds v1.0.0
with the defaults from the requirements, **as a draft**: publishing needs a real reviewer,
and the seeder does not invent one. Publish it with this endpoint once it has been
reviewed. The same defaults are in `client/src/screening/protocol.ts`.
- **Every amount is whole pesewas** (GHS 1 = 100 pesewas): `5000` is GHS 50.00. Money is
  never a decimal or float in this API, so adding up commission and credit never picks up
  rounding errors. Show it as cedis by dividing by 100; send it back as pesewas.
- Every value is `null` (and `updated_at` too) until an admin first sets them. There are
  no default amounts: the retail price and commission are open questions (Q-05, Q-06).

### PUT /api/admin/price-settings

Set all four values. Body: the four `*_pesewas` fields above, each required, a whole
number from `0` up. Returns `200` with the same shape as the GET.

- The change is recorded in the audit log (`entity_type: price_settings`), with the
  admin and the old and new values of what changed. That log is the history of these
  settings: see `GET /api/admin/audit-logs`. Saving the same values again logs nothing.
- `422` with `details` for a missing value, a decimal, a negative number or text.

All endpoints return JSON. Every endpoint except `/api/health` requires a Supabase access
token (`Authorization: Bearer <token>`). Roles are checked on the server for every request.
Sign-in happens directly with Supabase, not through this API (see `docs/auth.md`).

| Method | Path | Role | Purpose |
| --- | --- | --- | --- |
| GET | `/api/customers?phone=` | distributor | Find a returning customer |
| POST | `/api/customers` | distributor | Register, requires recorded consent |
| POST | `/api/screenings` | distributor | Submit raw trials, server scores and returns outcome |
| POST | `/api/sales` | distributor | Only against a screening scored BUY |
| GET | `/api/stock/mine` | distributor | Own stock by lens power |
| POST | `/api/allocations/{id}/confirm` | distributor | Confirm receipt, enter quantities |
| GET | `/api/referrals/mine` | distributor | Open referrals assigned to me |
| POST | `/api/sync` | distributor | Batch replay of queued records |
| GET | `/api/metrics` | admin | Programme metrics, filterable |
| GET | `/api/flags` | admin | Quality flags |

## POST /api/screenings

The phone sends observations only. Note there is no `outcome` field in the request.

```json
{
  "id": "uuid",
  "idempotency_key": "uuid",
  "customer_id": 42,
  "age": 52,
  "red_flags": [],
  "distance_va_fails": false,
  "started_at": "2026-11-23T10:04:11Z",
  "completed_at": "2026-11-23T10:05:02Z",
  "calibration": { "pxPerMm": 11.4, "dpr": 3, "calibratedAt": "..." },
  "lux": 320,
  "distance_aid_used": true,
  "trials": [
    { "seq": 1, "level": 8, "logmar": 0.60, "shown": 90,
      "answer": 90, "ms": 1840, "strokePx": 9.2 }
  ]
}
```

Response:

```json
{
  "outcome": "BUY",
  "reason": "nvi_detected",
  "last_passed": 9,
  "recommended_power": 2.00,
  "protocol_version": "1.0.0",
  "flags": []
}
```

## Errors

Every failed `/api` request returns the same JSON shape (X-13), whatever went wrong, so the
client handles errors in one place:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "Some fields are not valid.",
    "details": { "phone": ["The phone field is required."] },
    "request_id": "9f1c2a4e-..."
  }
}
```

| Field | Meaning |
| --- | --- |
| `code` | Stable, machine-readable. Branch on this in the client, never on `message` |
| `message` | Short and safe to show to the user. It never contains model names, SQL or file paths |
| `details` | Field errors for `422` (`{ field: [messages] }`), otherwise `null` |
| `request_id` | Echo of the `X-Request-Id` header. Quote it when reporting a problem (#5) |

| Status | `code` | When |
| --- | --- | --- |
| 400 | `bad_request` | The request is malformed |
| 401 | `unauthenticated` | No valid Supabase access token |
| 403 | `forbidden` | Signed in, but this role or owner may not do this |
| 404 | `not_found` | Unknown route, or the record does not exist (or is not yours) |
| 405 | `method_not_allowed` | Wrong HTTP method. The `Allow` header lists the right ones |
| 409 | `conflict` | Conflicts with the current state |
| 422 | `validation_failed` | Input failed validation; see `details` |
| 429 | `too_many_requests` | Rate limit hit. Wait for the `Retry-After` header (seconds) |
| 500 | `server_error` | Unexpected failure. Logged on the server |
| 503 | `service_unavailable` | Temporarily down (e.g. the database) |

With `APP_DEBUG=true` (local only), a `500` adds `details.debug` with the exception class,
message and file. With `APP_DEBUG=false` there are never stack traces or SQL in a response.

`GET /api/health` keeps its own body (`{ "status": "degraded", "database": "error" }`) for
its `503`, because uptime checks read it.

For server developers: throw exceptions as usual (`abort(404)`, Form Request validation,
policies). `app/Exceptions/ApiErrorRenderer.php` shapes them, and Swagger documents the same
shape automatically. To add a code, add its status to `ApiErrorRenderer::ERRORS`.
