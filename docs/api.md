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
| GET | `/api/admin/regions` | admin | List regions: see below |
| POST | `/api/admin/regions` | admin | Create a region: see below |
| GET | `/api/admin/regions/{id}` | admin | One region: see below |
| PATCH | `/api/admin/regions/{id}` | admin | Edit a region: see below |
| GET | `/api/admin/audit-logs` | admin | Search the audit log: see below |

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

### Regions: /api/admin/regions

The operating areas distributors work in (A-01). A region looks like:

```json
{ "id": 1, "name": "Ashanti", "description": "Kumasi and around" }
```

- `GET /api/admin/regions`: `200` with `{ "data": [region, …] }`, every region sorted by
  name. Not paginated.
- `POST /api/admin/regions`: body `{ "name": "Ashanti", "description": "Kumasi and around" }`.
  `name` is required, at most 120 characters and unique; `description` is optional (at most
  1000 characters). `201` with `{ "data": region }`.
- `GET /api/admin/regions/{id}`: `200` with `{ "data": region }`.
- `PATCH /api/admin/regions/{id}`: send only the fields to change; `"description": null`
  clears it. `200` with `{ "data": region }`.
- `422` with `details.name` when the name is missing, too long or already taken by another
  region. `404` when `{id}` isn't a region.
- Regions can't be deleted through the API.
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

All endpoints return JSON. Every endpoint except `/api/health` requires a Supabase access
token (`Authorization: Bearer <token>`). Roles are checked on the server for every request.
Sign-in happens directly with Supabase, not through this API (see `docs/auth.md`).

| Method | Path | Role | Purpose |
| --- | --- | --- | --- |
| GET | `/api/protocol/active` | distributor | Current thresholds, ladder, power table |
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
| POST | `/api/protocol` | admin | Publish a version — reviewer name required |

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
