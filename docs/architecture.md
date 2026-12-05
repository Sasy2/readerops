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

The near acuity ladder is scored by `App\Screening\AcuityLadder` from the near-phase
symbols and the protocol version the phone ran (S-94 to S-100):

- A level counts only when all its symbols were shown. It passes at the pass mark
  (3 of 5); a symbol not seen is wrong.
- The result is the smallest level passed. At or better than the impairment line
  (logMAR 0.27) it is **not impaired**, whatever came after.
- Worse than the line it is **impaired** once the next smaller level was shown and
  failed. If that level was never shown, it is **incomplete_render** when the screen
  could not draw it above the render floor, and **incomplete_level** otherwise.
- With nothing passed it is **no_level_passed** only if the largest level (N64) was
  failed, otherwise **incomplete_level**.

If the phone could send a result, a distributor could send any result, and the
link between a verified screening and a commission would be decoration. That link
is the product.

## Integrity flags

A flag asks a person to look; it **never changes an outcome or blocks a sale** (S-108 to
S-116). They are stored in `quality_flags`, with the distributor, and the screening when
there is one.

- **Per screening**, raised when the screening is stored (`App\Screening\IntegrityChecks`):
  - Timing: `too_fast` (A-11), `trial_too_fast` (A-80).
  - Calibration: `uncalibrated`, `implausible_calibration` (A-82), `old_calibration` (A-43).
  - Conditions: `lighting_out_of_range`, `no_distance_aid`, `below_render_floor` (A-75).
  - Answers and powers: `repeated_pattern`, `power_mismatch` (S-77).

  The thresholds come from the protocol version the phone ran, and from
  `config/integrity.php` for the ones it doesn't hold.
- **Per distributor**, from `php artisan integrity:check-distributors` every hour
  (`App\Screening\DistributorChecks`). Each is raised at most once a day per distributor:
  - `too_many_registrations` (A-39)
  - `shared_device` (A-40): one phone, known by its saved calibration, screening for
    several distributors
  - `high_abandon_rate` (A-42)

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
- `screenings`, `screening_symbols` and `audit_logs` are append only, enforced in the
  database rather than by remembering not to write an UPDATE: a trigger rejects every
  UPDATE and DELETE, on Postgres and on the SQLite the tests use (S-107). On Postgres the
  screenings tables also have UPDATE, DELETE and TRUNCATE revoked from the migrating role.
  A wrong screening is never corrected in place; a later screening replaces it
- A customer's phone number is encrypted at rest with `APP_KEY` (`customers.phone`).
  Lookups go through `phone_hash`, an HMAC-SHA256 of the normalised number keyed with
  `APP_KEY`, so `024 123 4567` and `+233241234567` find the same customer. Rotating
  `APP_KEY` needs a re-encryption job for both columns
- On request an admin deletes a customer's name and phone (C-09); a daily job does the same
  after `CUSTOMER_RETENTION_DAYS` without a screening (X-16, off until Q-29 is decided). The
  row and its screenings stay, so statistics still count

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

## SMS

Every SMS goes through `App\Sms\SmsService` (A-57, A-58). It fills the template, saves a
row in `sms_messages` with the delivery status (`pending` → `sent` or `failed`), and hands
the message to an `App\Sms\SmsSender`.

**Drivers.** `SMS_DRIVER` picks the sender (`config/services.php` > `sms`, bound in
`AppServiceProvider`). The course build only has `log`: SMS are written to the log, not
sent. To add a real provider, write a class that implements `SmsSender` and add a `match`
arm for its name; `SmsService` does not change.

**No phone numbers in logs or tables.** The log driver writes one line per SMS with the
message id, template, recipient type and recipient id, never the phone number or the text
(the text can hold a name and an amount). `sms_messages` keeps the same ids, not the phone
or the text. A driver that fails is recorded as `failed` and logged with the message id and
exception class only, because a provider's error can quote the number.

**When SMS are sent.** Call these after the record is committed. A failed SMS never throws,
so it cannot undo a sale or repayment:

| Event | Method | Templates |
| --- | --- | --- |
| Sale (C-03, S-91) | `sendSaleMessages()` | `receipt`, then `aftercare` |
| Referral (C-04) | `sendReferral()` | `referral` |
| Stock credit repayment (D-44) | `sendRepaymentReceipt()` | `repayment_receipt`, to the distributor |
| Referral still open after `SMS_REFERRAL_REMINDER_DAYS` (7) (C-05) | `sendReferralReminder()`, daily `sms:send-referral-reminders` | `reminder` |
| `SMS_SECOND_PAIR_OFFER_DAYS` (30) after a sale (C-06) | `sendSecondPairOffer()`, daily `sms:send-second-pair-offers` | `second_pair_offer` |

**Opt-out (C-07, C-08).** A customer who replies `STOP` (`POST /api/sms/inbound`, see
`docs/api.md`) gets `customers.sms_opted_out_at` and is never texted again. `SmsService::send()`
checks it itself, so every method above, and any added later, obeys it: a customer SMS goes
out only when the customer exists, hasn't opted out, still has a phone (not deleted, #29), and
the number passed in is their own. Otherwise nothing is sent or recorded, the method returns
`null`, and the log gets the template and customer id only. Distributor SMS are not affected.
There is no way to opt back in yet.

**Scheduled SMS, exactly once.** Each daily job stamps the row before sending
(`referrals.reminder_sent_at`, `sales.second_pair_offer_sent_at`) with a conditional update,
so a second run, or two runs at once, finds it taken and sends nothing. A send that fails is
recorded as `failed` and not retried. Opted-out customers and deleted phones are left out of
the query and refused by `SmsService` too. A job that missed days catches up on its next run.

`reminder` and `second_pair_offer` are editable now and are sent on a schedule from #50.

**Templates.** Admins edit the texts (`PUT /api/admin/sms-templates/{key}`). A template
nobody has edited has no row and uses its default text (`SmsTemplateKey::defaultBody()`).
Each template allows only its own `{placeholders}`, so an unknown one is refused when the
admin saves, not sent to a customer as `{name}`.
