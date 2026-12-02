# API reference

The live, always-current reference is the Swagger UI generated from the code: run the
server and open `/docs/api` (see README > API docs). The table below is the plan;
Swagger shows what is built.

| Method | Path | Role | Purpose |
| --- | --- | --- | --- |
| GET | `/api/health` | none | Server up and database reachable (`200` ok / `503` degraded) |

All endpoints return JSON. Every endpoint except `/api/health` requires a Supabase access
token (`Authorization: Bearer <token>`). Roles are checked on the server for every request.
Sign-in happens directly with Supabase, not through this API (see `docs/auth.md`).

| Method | Path | Role | Purpose |
| --- | --- | --- | --- |
| GET | `/api/me` | any | Who is signed in: id, name, role, status |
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
