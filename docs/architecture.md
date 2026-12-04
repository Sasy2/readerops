# Architecture

```
  Distributor PWA            Laravel REST API          Supabase (Postgres)
  own Android phone  ---->   auth and roles    ---->   screenings (append only)
  calibrated chart           server scoring            customers, stock by power
  guided protocol            idempotent sync           commissions, referrals
  offline queue
                                  ^
                                  |
                            Admin dashboard
                            browser, online
```

## The rule everything else follows

**The client observes. The server decides.**

The phone records what symbol was shown and what the customer answered. It sends
those raw trials. The server recomputes correctness, applies the pass rule, finds
the threshold, checks it against the protocol, and returns the outcome.

If the phone could send a result, a distributor could send any result, and the
link between a verified screening and a commission would be decoration. That link
is the product.

## Offline and sync

- Queue in IndexedDB, replay on reconnect
- Every record carries a client-minted UUID and an `idempotency_key`
- The server stores the key UNIQUE and returns the original record on a repeat
- A sale that would take stock negative is accepted and flagged, never silently
  dropped, because the glasses are already in the customer's hands

## Security

- PDO prepared statements everywhere, no exceptions
- CSRF token on every state-changing form
- `password_hash` / `password_verify`, never a homemade hash
- Role checked server-side on every request, never inferred from the UI
- CORS allows only the client at `CLIENT_URL`; production is HTTPS only (HTTP → 308)
- `/api` is rate limited per user, or per IP when signed out (`API_RATE_LIMIT_PER_MINUTE`)
- Laravel's tables are not reachable through Supabase's REST/GraphQL API: a migration
  revokes the `anon` and `authenticated` roles' rights on the `public` schema, including
  tables created later. The client only ever calls Laravel
- Account lock after repeated failed logins
- `screenings`, `screening_trials` and `audit_logs` are append only, enforced in the
  database rather than by remembering not to write an UPDATE (`audit_logs`: a trigger
  rejects every UPDATE and DELETE)

## Logging

Logs let us trace a problem a user reports, and must never become a copy of their
personal data (X-07, X-14).

**Request ids.** Every request gets an id (`AssignRequestId` middleware). The server
reuses the client's `X-Request-Id` header if it is a plain id (8–128 characters: letters,
digits, `.`, `_`, `-`), otherwise it generates a UUID. The id is returned in the
`X-Request-Id` response header, in the `request_id` of every API error body, and on every
log line of that request. To investigate a report, ask for the id and search the logs for
it.

**Where logs go.** Daily files in `server/storage/logs/laravel-YYYY-MM-DD.log`, kept
`LOG_DAILY_DAYS` days (default 14). Set with `LOG_STACK=daily` in `.env`.

**What is logged.**

- Every 5xx, exactly once, as one line with its request id:
  - an unhandled exception → `Unhandled exception` with the exception class, message,
    `file:line` and a short trace of `file:line Class::method` (never call arguments);
  - any other 5xx (e.g. `abort(503)`, the health check's 503) → `Server error response`
    with status, method and path (never the query string).
- Failed queries keep the database's error text, never the SQL or its bound values.
- 4xx responses are not logged: they are the client's mistake, not the server's.

**What is never logged.** Phone numbers, PINs, passwords, tokens (including
`Authorization` headers and cookies), secrets and keys, and screening results (outcome,
reason, acuity, trials, powers). Every file channel runs `App\Logging\Redactor` on each
line (`RedactSensitiveData` tap in `config/logging.php`):

- context keys like `phone`, `customer_phone`, `pin`, `password`, `token`,
  `authorization`, `outcome`, `trials`, `recommended_power` → `[redacted]`, at any depth;
- phone numbers (`0244123456`, `+233 24 412 3456`), `Bearer …` and JWTs in any text →
  `[redacted]`.

The redaction is a safety net, not permission. When you write `Log::…`:

- log ids (`customer_id`, `screening_id`), never the person's details;
- pass data as context (`Log::info('Sale recorded', ['sale_id' => $id])`), not in the message;
- a new kind of personal field means a new entry in `Redactor::SENSITIVE_KEYS`, with a test.
