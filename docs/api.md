# API reference

The live, always-current reference is the Swagger UI generated from the code: run the
server and open `/docs/api` (see README > API docs). The table below is the plan;
Swagger shows what is built.

| Method | Path | Role | Purpose |
| --- | --- | --- | --- |
| GET | `/api/health` | none | Server up and database reachable (`200` ok / `503` degraded) |
| GET | `/api/me` | any signed-in user | Who is signed in: see below |
| POST | `/api/sms/inbound` | SMS provider (shared secret) | A customer's SMS reply; `STOP` opts them out: see below |
| GET | `/api/admin/admins` | admin | List admins who have access: see below |
| POST | `/api/admin/admins` | admin | Invite an admin by email: see below |
| DELETE | `/api/admin/admins/{id}` | admin | Remove an admin: see below |
| GET | `/api/admin/sms-templates` | admin | Every SMS template and its text: see below |
| PUT | `/api/admin/sms-templates/{key}` | admin | Edit an SMS template's text: see below |
| GET | `/api/admin/sms-messages` | admin | Sent SMS and their delivery status: see below |
| GET | `/api/admin/regions` | admin | List regions: see below |
| POST | `/api/admin/regions` | admin | Create a region: see below |
| GET | `/api/admin/regions/{id}` | admin | One region: see below |
| PATCH | `/api/admin/regions/{id}` | admin | Edit a region: see below |
| GET | `/api/admin/distributors` | admin | List distributors: see below |
| POST | `/api/admin/distributors` | admin | Register a distributor (creates their login): see below |
| GET | `/api/admin/distributors/{id}` | admin | One distributor: see below |
| PATCH | `/api/admin/distributors/{id}` | admin | Move a distributor to another region or community: see below |
| PUT | `/api/admin/distributors/{id}/training` | admin | Record a distributor's training date: see below |
| POST | `/api/admin/distributors/{id}/deactivate` | admin | Deactivate a distributor: see below |
| PUT | `/api/admin/distributors/{id}/pin` | admin | Reset a distributor's PIN: see below |
| GET | `/api/admin/audit-logs` | admin | Search the audit log: see below |
| GET | `/api/admin/stock` | admin | Stock totals by lens power: see below |
| POST | `/api/admin/stock/receipts` | admin | Record stock received: see below |
| POST | `/api/admin/stock/returns` | admin | Record stock a distributor returns to the store: see below |
| POST | `/api/admin/stock/write-offs` | admin | Write off lost or broken stock, with a reason: see below |
| PUT | `/api/admin/stock/thresholds` | admin | Set a low-stock threshold: see below |
| GET | `/api/admin/stock/low` | admin | Distributors low on stock: see below |
| GET | `/api/admin/allocations` | admin | Stock sent to distributors, pending or confirmed: see below |
| POST | `/api/admin/allocations` | admin | Allocate stock to a distributor: see below |
| GET | `/api/admin/allocations/{id}` | admin | One allocation: see below |
| GET | `/api/admin/distributors/{id}/stock` | admin | What a distributor holds, by lens power: see below |
| GET | `/api/distributor/stock` | distributor | My stock by lens power, with the low-stock warning: see below |
| GET | `/api/distributor/allocations` | distributor | Stock sent to me, pending or confirmed: see below |
| GET | `/api/distributor/allocations/{id}` | distributor | One allocation sent to me: see below |
| POST | `/api/distributor/allocations/{id}/confirm` | distributor | Confirm the pairs that arrived: see below |
| GET | `/api/admin/credit` | admin | Every distributor's balance, next due date and overdue flag: see below |
| GET | `/api/admin/distributors/{id}/credit` | admin | One distributor's balance and full credit history: see below |
| POST | `/api/admin/distributors/{id}/repayments` | admin | Record cash a distributor paid in person: see below |
| GET | `/api/admin/stock-requests` | admin | Every distributor's stock requests: see below |
| POST | `/api/distributor/stock-requests` | distributor | Ask for more stock of a lens power: see below |
| GET | `/api/distributor/stock-requests` | distributor | My stock requests: see below |
| GET | `/api/distributor/stock-requests/{id}` | distributor | One of my stock requests: see below |

| GET | `/api/distributor/referrals` | distributor | Referrals assigned to me: see below |
| GET | `/api/distributor/referrals/{id}` | distributor | One referral assigned to me: see below |
| POST | `/api/distributor/referrals/{id}/outcome` | distributor | Record how a follow-up ended: see below |


| GET | `/api/distributor/credit` | distributor | What I owe, each unpaid allocation's due date, my repayments: see below |
| GET | `/api/distributor/statements` | distributor | My monthly commission statements, and this month's verified vs pending: see below |
| GET | `/api/distributor/statements/{id}` | distributor | One of my statements, with the sales it pays for: see below |

| GET | `/api/distributor/customers` | distributor | Your own customers, searchable: see below |
| POST | `/api/distributor/customers/lookup` | distributor | Find a returning customer by phone: see below |
| POST | `/api/distributor/customers` | distributor | Register a customer, only with consent: see below |
| GET | `/api/distributor/customers/{id}` | distributor | One of your own customers: see below |
| GET | `/api/distributor/customers/{id}/history` | distributor | A customer's screenings and referrals: see below |


| GET | `/api/admin/price-settings` | admin | Prices, commission and unit cost: see below |
| PUT | `/api/admin/price-settings` | admin | Change them (audited): see below |
| GET | `/api/protocol/active` | admin, distributor | The protocol screenings run under now: see below |
| GET | `/api/admin/protocol-versions` | admin | Every protocol version, the change history: see below |
| POST | `/api/admin/protocol-versions` | admin | Create a draft: see below |
| GET | `/api/admin/protocol-versions/{id}` | admin | One version |
| PUT | `/api/admin/protocol-versions/{id}` | admin | Edit a draft: see below |
| POST | `/api/admin/protocol-versions/{id}/publish` | admin | Publish with a reviewer, making it active: see below |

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
- `region` (the region's name), `community` and `can_screen` are only present for a
  distributor. `region` and `community` are `null` until an admin assigns them
  (`PATCH /api/admin/distributors/{id}`). `can_screen` is `false` until an admin records their
  training (A-04): the app shows no screening until it is `true`.
- The phone number is never returned.
- `401` without a valid token, `403` for a deactivated account or a user with no profile
  (error shape below).

### GET /api/admin/admins

Every admin who has access, newest first, so the Settings page can show who has access and
remove one. Removed admins are not listed. Not paginated.

```json
{
  "data": [
    {
      "id": "6a1c2d3e-1111-4222-8333-444455556666",
      "full_name": "Esi Owusu",
      "email": "esi@example.test",
      "role": "admin",
      "status": "invited",
      "is_me": false
    }
  ]
}
```

- `status` is `invited` until they first sign in through the invite link, then `active`.
- `is_me` marks the signed-in admin, who cannot remove themselves (`409` below).
- Emails and invite state come from Supabase, one lookup per admin. `email` is `null` only
  if the Supabase login is gone. `503` when Supabase cannot be reached.

### POST /api/admin/admins

Invite an admin. Body: `{ "email": "esi@example.test", "full_name": "Esi Owusu" }`.
Supabase emails them a link to set their password, and they become an active admin.

- `201` with the new admin in the same shape as the list, `status: "invited"`.
- Inviting someone who hasn't accepted yet sends the email again (`201`, same `id`).
- `422` with `details.email` when the email is invalid or already has an account.

### DELETE /api/admin/admins/{id}

Remove an admin: their profile is deactivated and their Supabase login banned, so their
access ends at once, even with a token that hasn't expired.

- `204` when removed. Removing an admin again is fine.
- `404` when `{id}` isn't an admin account (distributors are removed elsewhere).
- `409` (`code: conflict`) when an admin tries to remove themselves.

### GET /api/admin/sms-templates

The six SMS templates (A-57), in this order: `receipt`, `referral`, `reminder`,
`second_pair_offer`, `aftercare`, `repayment_receipt`.

```json
{
  "data": [
    {
      "key": "receipt",
      "recipient": "customer",
      "body": "Thank you for buying reading glasses from {distributor_name}. You paid GHS {amount} on {date}. Keep this SMS as your receipt.",
      "placeholders": ["distributor_name", "amount", "date"],
      "edited": false,
      "updated_at": null
    }
  ]
}
```

- `recipient` is `customer`, or `distributor` for `repayment_receipt` (D-44).
- `edited` is `false` (and `updated_at` `null`) while the default text is in use.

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
- Every create and edit is written to the audit log (`entity_type: "regions"`).

### Distributors: /api/admin/distributors

Admins register distributors, which creates their login, and see them all (A-01, A-02,
A-07). `{id}` is the distributor's Supabase user id. A distributor looks like:

```json
{
  "id": "7b2d3e4f-2222-4333-8444-555566667777",
  "full_name": "Kofi Asante",
  "phone": "+233241234567",
  "region": { "id": 1, "name": "Ashanti" },
  "community": "Ejisu",
  "trained_on": null,
  "status": "active",
  "stock_held": 10,
  "last_activity_at": "2026-12-03T10:00:00Z",
  "created_at": "2026-12-01T09:00:00.000000Z"
}
```

- `GET /api/admin/distributors`: every distributor, active and deactivated, sorted by name,
  50 per page (`?page=2`). `stock_held` is the pairs they hold across every lens power.
  `last_activity_at` is their latest stock request for now. Screenings and sales count too
  once they are recorded (#31).
- `POST /api/admin/distributors`: body `full_name`, `phone` (a Ghana number in any common
  form), `region_id` and `community`, plus **one** kind of login:
  - `pin` (6 digits): they sign in with their phone and PIN. The server builds the login
    email from the phone (`docs/auth.md`).
  - or `email` + `password` (at least 8 characters): they sign in with those.

  `201` with `{ "data": distributor }`. `422` on `phone` when the phone already has a login,
  on `email` when the email does, and on `pin` when both kinds of login are sent. `503` when
  Supabase cannot be reached.
- `GET /api/admin/distributors/{id}`: `200` with `{ "data": distributor }`.
- `PATCH /api/admin/distributors/{id}`: send `region_id`, `community` or both. `200` with
  `{ "data": distributor }`.
- `404` when `{id}` isn't a distributor. Distributors registered before regions existed have
  `region` and `community` `null` until an admin sets them with `PATCH`.
- Status lives on the login's profile, not in `distributors`.
- `PUT /api/admin/distributors/{id}/training`: body `{ "trained_on": "2026-11-20" }`, a
  `YYYY-MM-DD` day not in the future (A-03). Sending it again corrects the date. Until it is
  set the distributor can't screen (`can_screen: false` in `/api/me`, A-04). `200` with
  `{ "data": distributor }`.
- `POST /api/admin/distributors/{id}/deactivate`: no body. Their access ends at once, even
  with a token that hasn't expired, and their records are kept (A-05). Deactivating again is
  fine. `200` with `{ "data": distributor }`, `status: "deactivated"`.
- `PUT /api/admin/distributors/{id}/pin`: body `{ "pin": "730215" }`, 6 digits (A-06). The
  admin passes the PIN on in person; there is no self-service reset. Devices already signed in
  stay signed in. `204`. `404` when the distributor has no login.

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

### PUT /api/admin/sms-templates/{key}

Edit a template's text. Body: `{ "body": "Thanks! {distributor_name} got GHS {amount} on {date}." }`.
The new text is used for every SMS sent from then on.

- `200` with `{ "data": { …the template, as above } }`, the first edit included.
- `404` when `{key}` isn't one of the six templates.
- `422` with `details.body` when the text is empty, longer than 306 characters (two SMS
  parts), or uses a placeholder this template doesn't have, e.g. `{amount}` in `referral`.

### GET /api/admin/sms-messages

Every SMS sent, newest first, 50 per page (`?page=2`), with its delivery status (A-58). Filter
with `?status=` (`pending`, `sent`, `failed`) and `?template=` (a template key).

```json
{
  "data": [
    {
      "id": "9b2c4f7e-…",
      "template": "receipt",
      "recipient_type": "customer",
      "recipient_id": "42",
      "status": "sent",
      "driver": "log",
      "sent_at": "2026-12-04T10:00:00.000000Z",
      "created_at": "2026-12-04T10:00:00.000000Z"
    }
  ],
  "links": { "…": "…" },
  "meta": { "current_page": 1, "per_page": 50, "total": 1, "…": "…" }
}
```

- The phone number and the text are never returned or stored (X-14). `recipient_id` is the
  customer id, or the distributor's profile id.
- `422` with `details.status` or `details.template` for an unknown filter value.

### POST /api/sms/inbound

The SMS provider calls this when a customer replies to one of our SMS (C-07). A reply of
`STOP` opts the customer out: no SMS is sent to them again, by any path (C-08). Any other
reply is ignored. There is no sign-in: the provider has no ReaderOps login.

- Header `X-Sms-Webhook-Secret`: the shared secret from `SMS_INBOUND_SECRET` in the server's
  `.env`. Missing or wrong → `403`, checked before the body. While `SMS_INBOUND_SECRET` is
  empty every request is `403`, so the webhook is off until it is set.
- Body: `{ "from": "+233244123456", "text": "STOP" }`. `from` is a Ghana number in any common
  form; `text` is up to 1600 characters. `STOP` is matched whole, ignoring case and spaces
  around it (`stop`, ` Stop `), not inside a longer text.
- `204` for every valid request, whether or not `from` is a customer's number and whether or
  not the text was `STOP`, so the webhook can't be used to find out who is registered.
  Replying `STOP` again keeps the first opt-out time.
- `422` with `details.from` / `details.text` when the body isn't valid.
- `429` after `SMS_INBOUND_RATE_LIMIT_PER_MINUTE` (default 30) requests a minute from one IP
  address, on top of the API-wide limit.
- The number and the text are never logged or stored; the log line holds the customer id.
- The body shape is ours, not a provider's: there is no real SMS provider yet. A provider
  that posts another shape needs a small adapter when one is chosen.

### Stock by lens power

Stock is counted per lens power, in dioptres (`2.25`). A lens power must be inside the
active protocol's `power_min` to `power_max`, in steps of 0.25 (A-78). Until a protocol
version is published, the range is 1.00 to 3.00 (`server/config/protocol.php`). Anything else
is `422`. Powers come back as JSON numbers (`2.25`, `2.0`).

Every change to a quantity writes a `stock_movements` row in the same transaction, and every
change to `store_stock` is in the audit log.

### GET /api/admin/stock

A-23: for each lens power that is stocked or has a threshold, lowest first: the pairs in
Eyecon's store, held by all distributors together, and in all. `totals` adds up every power.

```json
{
  "data": [
    { "lens_power": 2.0, "store": 30, "distributors": 10, "total": 40, "low_stock_threshold": 5 },
    { "lens_power": 2.5, "store": 0, "distributors": 3, "total": 3, "low_stock_threshold": null }
  ],
  "totals": { "store": 30, "distributors": 13, "total": 43 }
}
```

`data` is `[]` and every total `0` before any stock exists.

### POST /api/admin/stock/receipts

A-18: add a delivery to Eyecon's store, one line per lens power. All lines are saved or none.

```json
{
  "items": [
    { "lens_power": 1.5, "quantity": 40 },
    { "lens_power": 2.25, "quantity": 12 }
  ],
  "note": "Delivery 0042"
}
```

- `201` with the movements written, one per line:
  `{ "data": [{ "id", "type": "received", "lens_power", "quantity", "distributor_id": null, "user_id", "note", "created_at" }] }`.
  `distributor_id` is `null` because the stock went to the store.
- `422` with `details` when `items` is empty, a power is repeated or not a stocked power, or a
  quantity is not a whole number from 1 to 100000.

### POST /api/admin/stock/returns

A-26: a distributor brings pairs back to the store, one line per lens power, all or nothing.
Works for a deactivated distributor too.

```json
{
  "distributor_id": "e6253f9f-0cab-46f7-bf66-616d8f21809e",
  "items": [{ "lens_power": 2.0, "quantity": 3 }],
  "note": "Moving away"
}
```

- `201` with the movements written, **two per line**: the pairs leaving the distributor
  (`type: "returned"`, `distributor_id` set, negative `quantity`), then arriving in the store
  (`distributor_id: null`, positive `quantity`). The store's count goes up, the distributor's
  down.
- `422` on `items.N.quantity` when the distributor holds fewer pairs, e.g. "The distributor
  holds only 0 pairs of this power." Nothing is saved then. `422` on `distributor_id` when
  it isn't a distributor.
- Any lens power the distributor holds can be returned, even one outside today's protocol
  range.
- A return lowers what the distributor owes (A-66) once balances exist (#27).

### POST /api/admin/stock/write-offs

A-27: remove pairs that are lost, broken or stolen, all or nothing. Body: `items` as above, a
required `reason` (up to 255 characters), and `distributor_id` for a distributor's stock. Leave
`distributor_id` out for Eyecon's store.

- `201` with one `written_off` movement per line, negative `quantity`, and the reason as its
  `note`.
- `422` on `reason` when it's missing ("Say why this stock is written off."), and on
  `items.N.quantity` when fewer pairs are held ("The store holds only 6 pairs of this
  power."). Nothing is saved then.

### PUT /api/admin/stock/thresholds

A-24: set the low-stock threshold for a lens power. Body:
`{ "lens_power": 2.0, "low_stock_threshold": 5 }`. `null` turns the alert off for that power.
The store quantity does not change. A power not yet in stock is added with quantity `0`.

- `200` with `{ "data": { "lens_power": 2.0, "quantity": 30, "low_stock_threshold": 5 } }`.
- `422` when the power is not stocked, `low_stock_threshold` is missing, or it is not a
  whole number of 0 or more.

### GET /api/admin/stock/low

A-25: every active distributor holding fewer pairs of a lens power than its threshold, fewest
pairs first. Only powers a distributor has held are listed. Holding exactly the threshold is
not low. `data` is `[]` when nobody is low.

```json
{
  "data": [
    {
      "distributor": { "id": "e6253f9f-0cab-46f7-bf66-616d8f21809e", "full_name": "Kofi Asante" },
      "lens_power": 2.0,
      "quantity": 4,
      "low_stock_threshold": 5
    }
  ]
}
```

### Allocations: /api/admin/allocations

Admins send stock from the store to a distributor (A-19), with the day it must be paid for
(A-61). An allocation stays `pending` until the distributor confirms what arrived (A-20,
D-23, see "Confirming an allocation" below). **Allocating moves no stock** and writes no `stock_movements` row (A-21): the store
keeps its pairs until the confirmation.

```json
{
  "id": 3,
  "distributor": { "id": "e6253f9f-0cab-46f7-bf66-616d8f21809e", "full_name": "Kofi Asante" },
  "status": "pending",
  "lines": [
    { "lens_power": 1.5, "quantity": 20, "received_quantity": null },
    { "lens_power": 2.25, "quantity": 10, "received_quantity": null }
  ],
  "total_quantity": 30,
  "repayment_due_on": "2027-01-04",
  "note": "Answers request 7",
  "created_by": "5d1e…",
  "mismatch": false,
  "confirmed_at": null,
  "created_at": "2026-12-04T14:00:00.000000Z"
}
```

- `POST /api/admin/allocations`: body `distributor_id` (an active distributor), `lines`
  (`[{ "lens_power": 2.25, "quantity": 10 }]`, each power once, a stocked power, 1 to 100000
  pairs), `repayment_due_on` (`YYYY-MM-DD`, today or later) and an optional `note`. `201` with
  `{ "data": allocation }`.
- **A line may ask for at most the pairs free in the store**: its quantity minus what other
  `pending` allocations already promise. Otherwise `422` on `lines.N.quantity`, e.g. "Only 5
  pairs of this power are free in the store." This keeps confirmations from taking the store
  below zero.
- `GET /api/admin/allocations`: newest first, 50 per page. Filter with `?distributor_id=` and
  `?status=pending` or `confirmed`. `GET /api/admin/allocations/{id}`: one allocation.
- `received_quantity` and `confirmed_at` stay `null` until the distributor confirms.
- `mismatch` (A-41) is `true` once the distributor confirmed a different number of pairs than
  were sent on any line. It is always `false` while pending.
- Every allocation and line is in the audit log.

### GET /api/admin/distributors/{id}/stock

A-22: the pairs a distributor holds now, lowest power first:
`{ "data": [{ "lens_power": 1.5, "quantity": 0 }, { "lens_power": 2.5, "quantity": 3 }] }`.
Only confirmed allocations count; pending ones are in `GET /api/admin/allocations?status=pending`.
A power they have run out of is listed with `0`. `404` when `{id}` isn't a distributor.

### GET /api/distributor/stock

D-22, D-25: the pairs the signed-in distributor holds now, lowest power first. Only
confirmed allocations count: pending ones are in `GET /api/distributor/allocations`. A power
they have run out of is listed with `0`. `data` is `[]` before their first confirmation.

```json
{
  "data": [
    { "lens_power": 1.5, "quantity": 4, "low_stock_threshold": 5, "low_stock": true },
    { "lens_power": 2.5, "quantity": 0, "low_stock_threshold": null, "low_stock": false }
  ]
}
```

- `low_stock_threshold` is the level Eyecon set for that power (A-24), `null` when none is set.
- `low_stock` is `true` when they hold fewer pairs than the threshold. Holding exactly the
  threshold is not low, the same rule as `GET /api/admin/stock/low`.
- Always the signed-in distributor's own stock (X-01); a `distributor_id` in the query is
  ignored. `403` for an admin.

### Confirming an allocation: /api/distributor/allocations

A distributor sees the stock sent to them and confirms the pairs that actually arrived
(D-23). Allocations look as in "Allocations" above. A distributor only ever sees and confirms
their own (X-01): another distributor's allocation is `403`, an unknown id `404`.

- `GET /api/distributor/allocations`: newest first, 50 per page, with `links` and `meta`.
  `?status=pending` lists the ones still to confirm.
- `GET /api/distributor/allocations/{id}`: one allocation.

#### POST /api/distributor/allocations/{id}/confirm

Body: one line for **every** lens power of the allocation, with the pairs that arrived:

```json
{
  "lines": [
    { "lens_power": 1.5, "received_quantity": 18 },
    { "lens_power": 2.25, "received_quantity": 10 }
  ]
}
```

All of this happens in one transaction; if any part fails, nothing is saved:

1. Each line's `received_quantity` is set, the allocation becomes `confirmed` and
   `confirmed_at` is set.
2. The received pairs move from the store to the distributor (A-21): two `stock_movements`
   rows per power, `type: "allocated"`, negative on the store and positive on the
   distributor. A line of `0` pairs moves nothing.
3. A `charge` of received pairs × the current unit cost is added to their balance (A-60), due
   on `repayment_due_on` (A-61). See "Stock credit" below.

Responses:

- `200` with `{ "data": allocation }`, now `confirmed`. `mismatch` is `true` when fewer pairs
  arrived than were sent (A-41). The pairs that did not arrive stay counted in the store.
- **Confirming again** with the same quantities returns `200` with the same allocation and
  changes nothing: no stock moves and nothing is charged twice (X-06), so a retried sync is
  safe. With **different** quantities it is `409` (`conflict`).
- `422` with `details`:
  - `lines` is missing or empty, a power is repeated, or `received_quantity` is not a whole
    number of 0 or more;
  - `lines.N.received_quantity`: more pairs than were sent ("Only 20 pairs of this power were
    sent."), or the store now holds fewer pairs than arrived ("The store holds only 4 pairs of
    this power.", e.g. after a write-off from the store);
  - `lines.N.lens_power`: the power is not in the allocation;
  - `lines`: a power of the allocation is missing ("Say how many pairs arrived of every lens
    power: 2.25.");
  - `unit_cost_pesewas`: no unit cost is set yet in price settings.
- `403` for another distributor's allocation or for an admin.

### Stock credit

What each distributor owes Eyecon for stock (A-60 to A-67). Every amount is **whole pesewas**
(`5000` is GHS 50.00). The balance comes from an append-only list of entries: no entry is ever
changed or deleted, so the history is complete (A-67).

| Entry `type` | When | `amount_pesewas` |
| --- | --- | --- |
| `charge` | The distributor confirms an allocation (`POST /api/distributor/allocations/{id}/confirm`): received pairs × unit cost (A-60), due on the allocation's `repayment_due_on` (A-61) | positive |
| `repayment` | An admin records cash handed over in person (A-62, A-63) | negative |
| `return_credit` | Stock is returned to the store (`POST /api/admin/stock/returns`): pairs × the unit cost they were charged at (A-66) | negative |

- The **unit cost is fixed when a charge is written**, so changing it in price settings never
  changes an old debt. Charging needs a unit cost: until one is set, confirming fails with
  `422` on `unit_cost_pesewas`.
- **Next due date** (A-64): payments clear the oldest charge first (by due date), so it's the
  due date of the oldest charge not yet fully paid. `null` when nothing is owed.
- **Overdue** (A-65): the next due date has passed (being due today is not late).
- A return never takes the balance below zero, and a **write-off doesn't change it**: stock in a
  distributor's care stays theirs to pay for.

#### GET /api/admin/credit

Every distributor, sorted by name, not paginated. `?overdue=true` lists only those who are late.

```json
{
  "data": [
    {
      "distributor": { "id": "e6253f9f-0cab-46f7-bf66-616d8f21809e", "full_name": "Kofi Asante" },
      "balance_pesewas": 17500,
      "next_due_on": "2027-01-10",
      "overdue": false
    }
  ]
}
```

#### GET /api/admin/distributors/{id}/credit

One distributor's `balance_pesewas`, `next_due_on` and `overdue`, plus `entries`, newest first:

```json
{
  "data": {
    "balance_pesewas": 17500,
    "next_due_on": "2027-01-10",
    "overdue": false,
    "entries": [
      {
        "id": 3, "type": "repayment", "amount_pesewas": -5000, "quantity": null,
        "unit_cost_pesewas": null, "allocation_id": null, "due_on": null,
        "paid_on": "2026-12-03", "recorded_by": "5d1e…", "note": "Receipt 12",
        "created_at": "2026-12-04T15:00:00.000000Z"
      }
    ]
  }
}
```

`404` when `{id}` isn't a distributor.

#### POST /api/admin/distributors/{id}/repayments

Body: `{ "amount_pesewas": 5000, "paid_on": "2026-12-03", "note": "Receipt 12" }`. The signed-in
admin is recorded as the one who received it (A-63). `paid_on` can't be in the future.

- `201` with the distributor's credit, as `GET` returns it.
- `422` on `amount_pesewas` when it isn't a whole number of at least 1, or is more than they
  owe ("This is more than they owe (5000 pesewas).").

#### GET /api/distributor/credit

D-41 to D-43: what the signed-in distributor owes. Read-only: only an admin records a
repayment. It is always the signed-in distributor's own credit (X-01); a `distributor_id` in
the request is ignored. `403` for an admin. The numbers come from the same calculation as the
admin view, so the two always agree.

```json
{
  "data": {
    "balance_pesewas": 9000,
    "next_due_on": "2027-01-10",
    "overdue": false,
    "unpaid_charges": [
      {
        "allocation_id": 12, "quantity": 4, "amount_pesewas": 10000,
        "remaining_pesewas": 9000, "due_on": "2027-01-10", "overdue": false
      }
    ],
    "repayments": [
      { "id": 3, "amount_pesewas": 6000, "paid_on": "2026-12-03", "created_at": "2026-12-04T15:00:00.000000Z" }
    ]
  }
}
```

- `balance_pesewas`, `next_due_on`, `overdue` (D-41): as in the admin view above.
- `unpaid_charges` (D-42): each allocation not yet fully paid, oldest due date first.
  `remaining_pesewas` is what is still owed on it after payments cleared older charges first;
  the remaining amounts add up to the balance. `overdue` is true once its `due_on` has passed.
- `repayments` (D-43): cash paid, newest first. `amount_pesewas` is **positive** here (the
  admin view shows it as a negative entry). The admin who received it (`recorded_by`) and
  the admin's `note` are left out. Returned stock (`return_credit`) is not listed, but it
  is already counted in the balance and `remaining_pesewas`.
- With no debt: `balance_pesewas` `0`, `next_due_on` `null`, `overdue` `false` and both lists `[]`.

### Stock requests

D-24: a distributor asks Eyecon for more pairs of one lens power. A request only records the
ask: no stock moves, and no `stock_movements` row is written. Admins allocate stock separately
(see Allocations above). A distributor only ever sees their own requests (X-01).

A request looks like this everywhere:

```json
{
  "id": 7,
  "distributor": { "id": "e6253f9f-0cab-46f7-bf66-616d8f21809e", "full_name": "Kofi Asante" },
  "lens_power": 2.25,
  "quantity": 10,
  "note": "Market day on Friday",
  "created_at": "2026-12-04T09:30:00.000000Z"
}
```

### POST /api/distributor/stock-requests

Body: `{ "lens_power": 2.25, "quantity": 10, "note": "Market day on Friday" }`. `note` is
optional (up to 255 characters). The request is always made for the signed-in distributor; a
`distributor_id` in the body is ignored.

- `201` with `{ "data": <request> }`.
- `422` with `details` when the power is not a stocked power (same rule as receipts), or
  `quantity` is not a whole number from 1 to 1000.
- `403` for an admin: only distributors make requests.

### GET /api/distributor/stock-requests

The signed-in distributor's own requests, newest first, 50 per page (`?page=2`). Laravel's
`links` and `meta` (`meta.total`, `meta.last_page`) come with `data`. `data` is `[]` when
there are none.

### GET /api/distributor/stock-requests/{id}

One of the signed-in distributor's requests: `200` with `{ "data": <request> }`. `403` when
it belongs to another distributor, `404` when it does not exist.

### GET /api/admin/stock-requests

Every distributor's requests, newest first, 50 per page, with `links` and `meta` as above.


### Customers

The person a distributor is serving (C-02). A distributor finds them by phone (D-06), or
registers them with their consent (D-08, D-09, X-15). The phone number is **never** in a
response or a log (X-14): it is stored encrypted and looked up through a keyed hash, so any
written form of the same number (`024 123 4567`, `+233241234567`, `233241234567`) finds the
same customer. One customer per phone, across all distributors.

A customer looks like this to the distributor who registered them:

```json
{
  "id": 42,
  "registered_by_me": true,
  "name": "Akosua Boateng",
  "date_of_birth": "1968-03-14",
  "sex": "female",
  "language": "tw",
  "consented_at": "2026-12-04T10:00:00.000000Z"
}
```

**A customer another distributor registered** (D-40: any distributor can serve a returning
customer) is found with what screening needs, and not their name or consent record (X-01):

```json
{ "id": 42, "registered_by_me": false, "date_of_birth": "1968-03-14", "sex": "female", "language": "tw" }
```

The date of birth drives the age gates and the starting power (S-21, S-77); the language
runs the screening in the customer's language. Their history stays with the distributor
who registered them.

### GET /api/distributor/customers

D-06: the customers **you** registered, newest first, 50 per page (`?page=2`), with `links`
and `meta` like the other paginated lists. Each is a customer as above, plus
`last_screened_at` (`null` when never screened):

```json
{ "id": 42, "registered_by_me": true, "name": "Akosua Boateng", "date_of_birth": "1968-03-14", "sex": "female", "language": "tw", "consented_at": "2026-12-04T10:00:00.000000Z", "last_screened_at": "2026-12-01T09:00:00.000000Z" }
```

- `?search=` matches part of the name, ignoring case.
- **Not by phone.** A phone never goes in a URL (X-14), so find someone by phone with
  `POST /api/distributor/customers/lookup` below. It also finds customers another distributor
  registered (D-40), who are never listed here (X-01). The phone is encrypted, so only a whole
  number can be found, never part of one.
- `422` when `search` is over 120 characters; `403` for an admin.

### GET /api/distributor/customers/{id}

One customer **you** registered, as in the list above (with `last_screened_at`). The screening
uses it to reopen `/test?customer={id}` after a reload. `403` for another distributor's customer:
an id alone never reveals someone else's customer (X-01); serve them through the lookup (D-40).
`404` when no customer has this id.

### POST /api/distributor/customers/lookup

Body: `{ "phone": "024 123 4567" }`. The phone is in the body, not the URL, so it never lands
in an access log or the browser history.

- `200` with `{ "data": <customer> }`.
- `404` (`not_found`) when no customer has this phone: register them.
- `422` when `phone` is not a Ghana mobile number.

### POST /api/distributor/customers

Body:

```json
{
  "phone": "024 123 4567",
  "name": "Akosua Boateng",
  "date_of_birth": "1968-03-14",
  "sex": "female",
  "language": "tw",
  "consent": true
}
```

`consent` must be `true` (D-09, X-15). The server records `consented_at` (now) and the
signed-in distributor as the one who took consent; both are ignored if sent in the body. The
phone is stored as `+233XXXXXXXXX`.

- `201` with `{ "data": <customer> }`.
- `422` with `details` when `consent` is missing or not `true` ("Ask the customer for consent
  before saving."), the phone is not a Ghana number, `name` is empty or over 120 characters,
  `date_of_birth` is not a past `YYYY-MM-DD`, `sex` is not `female` or `male`, or `language`
  is missing. Nothing is saved.
- `409` (`conflict`) when a customer with this phone is already registered, by you or by
  another distributor. Look them up instead. The response holds none of their details.
- `403` for an admin: only distributors register customers.

### GET /api/distributor/customers/{id}/history

D-07: the screenings and referrals of a customer you registered, newest first, with the
outcome the server decided. It includes screenings another distributor did for them
(`served_by_me: false`). Purchases are added here once sales exist (#44).

```json
{
  "data": {
    "screenings": [
      {
        "id": "0b7c1f2e-…",
        "started_at": "2026-12-01T09:00:00.000000Z",
        "outcome": "BUY",
        "chosen_power": 1.5,
        "served_by_me": true
      }
    ],
    "referrals": [
      {
        "id": 7,
        "screening_id": "4f77f608-…",
        "status": "open",
        "created_at": "2026-12-01T09:05:00.000000Z",
        "closed_at": null
      }
    ]
  }
}
```

A referral shows its status only (`open`, `completed`, `declined`, `unreachable`), never a
diagnosis (S-75). `screenings` and `referrals` are `[]` when there are none. `403` for another distributor's customer, `404`
when the customer does not exist.

### Referrals: /api/admin/referrals

A screening the server scores REFER raises one referral (S-26, raised by the scorer, #34).
Admins follow each up: assign it to a distributor (A-46) and close it with how it ended
(A-47). There is no endpoint to create or delete a referral.

```json
{
  "id": 7,
  "status": "open",
  "days_open": 9,
  "customer": { "id": 42, "name": "Ama Owusu", "phone": "+233241234567" },
  "reason": "red_flag",
  "screening_id": "4f77f608-2b62-3d7c-9fce-0eecc7487bbf",
  "screened_by": { "id": "e6253f9f-…", "full_name": "Kofi Asante" },
  "assignee": null,
  "assigned_at": null,
  "closed_at": null,
  "close_note": null,
  "created_at": "2026-11-25T10:05:02.000000Z"
}
```

- `GET /api/admin/referrals`: **open referrals, longest waiting first** (A-45), 50 per page.
  `days_open` counts whole days since it was raised (until it was closed, for closed ones).
  Filter with `?status=` (`open`, `completed`, `declined`, `unreachable`) and
  `?assigned_to=<distributor id>`. `GET /api/admin/referrals/{id}`: one referral.
- `PUT /api/admin/referrals/{id}/assignee`: body `{ "distributor_id": "…" }`, an active
  distributor (`422` "Choose an active distributor." otherwise). Assigning again replaces
  the last assignee. `200` with the referral.
- `POST /api/admin/referrals/{id}/close`: body `status` (`completed`, `declined` or
  `unreachable`) and an optional `note` (max 255; never a diagnosis, S-75). `200` with the
  referral.
- Both return `409` once the referral is closed: a closed referral is final.
- `customer.name` and `customer.phone` are `null` after the customer's personal data is
  deleted (#29). Assigning and closing are in the audit log.

### My referrals: /api/distributor/referrals

D-34, D-35: a distributor follows up the referrals an admin **assigned** to them
(`PUT /api/admin/referrals/{id}/assignee`) and records how each ended. Referrals raised from
their own screenings but not assigned to them are not shown. A referral reassigned to someone
else stops being theirs at once (X-01).

A referral looks like this to the assigned distributor: only what they need to follow it up.
There is no customer phone and no other distributor's name (see the open question below).

```json
{
  "id": 7,
  "status": "open",
  "days_open": 9,
  "customer": { "id": 42, "name": "Ama Owusu" },
  "reason": "red_flag",
  "assigned_at": "2026-11-26T08:00:00.000000Z",
  "closed_at": null,
  "close_note": null,
  "created_at": "2026-11-25T10:05:02.000000Z"
}
```

- `GET /api/distributor/referrals`: every referral assigned to me, **open ones first, each
  group longest waiting first** (A-45), 50 per page, with `links` and `meta`. `data` is `[]`
  when there are none.
- `GET /api/distributor/referrals/{id}`: one of them.
- `POST /api/distributor/referrals/{id}/outcome`: body `status` (`completed`, `declined` or
  `unreachable`) and an optional `note` (max 255; never a diagnosis, S-75). The same rules as
  an admin closing it: the referral is closed, `closed_by` is the distributor, and the change
  is in the audit log with the distributor as the user. `200` with the referral.
- `409` when the referral is already closed, by an admin or by the distributor: a closed
  referral is final.
- `403` when the referral is not assigned to you (another distributor's, or unassigned),
  checked before the body; `404` when it does not exist; `403` for an admin.
- `customer.name` is `null` after the customer's personal data is deleted (#29).
- **Open question:** may the assigned distributor see the customer's phone to call them? The
  ticket does not say, so it is left out for now. Adding it is one line in
  `AssignedReferralResource`.

### GET /api/distributor/stats

The signed-in distributor's own numbers for this calendar month and last month (D-32), for the
home's **This month** (#119, #121). Months are in Ghana time (UTC). Only your own records count.

```json
{
  "data": {
    "this_month": {
      "from": "2026-12-01", "to": "2026-12-31",
      "screenings": 18, "sales": 7, "walk_aways": 2,
      "earnings": { "verified_pesewas": 6000, "pending_pesewas": 1000, "total_pesewas": 7000 }
    },
    "last_month": {
      "from": "2026-11-01", "to": "2026-11-30",
      "screenings": 14, "sales": 6, "walk_aways": 3,
      "earnings": { "verified_pesewas": 6000, "pending_pesewas": 0, "total_pesewas": 6000 }
    }
  }
}
```

- Each record counts in the month it happened on the phone: a screening when it started, a
  sale and its commission when it was sold, a walk-away when it was recorded. A record synced
  late still counts in the right month.
- `earnings` is the commission on the month's sales (#47), in whole pesewas (GHS 1 = 100).
  `verified` is earned; `pending` waits for a person to review a quality flag on the sale.
- Records still queued on the phone aren't here until they sync. The phone adds its own
  queue if it wants to show them as "waiting".

### Commission statements

A-48, D-33: one statement per distributor per month, built from **verified** commission only
(#47). Amounts are whole pesewas (GHS 1 = 100). A statement is a money record: it is audited
(X-07), never deleted, and its totals never change once generated. The database refuses a
delete and any change to `month`, `line_count` or `total_pesewas`. Paying a statement is #52.

**How statements are made.** `php artisan commission:generate-statements` runs at 01:00 on the
1st of every month (`routes/console.php`) and writes last month's statements. Give
`--month=YYYY-MM` to generate an earlier month; a month that isn't over is refused.

- **The month a line counts in is the month the server verified it** (`verified_at`), not
  the month the phone says the sale happened (`sold_at`). `verified_at` is the server's own
  clock; `sold_at` comes from the phone, and a sale can sync days late. Once a month is over
  nothing more can be verified in it, so its statement is complete when it is made.
- A statement is made only for a distributor with verified commission to put on it.
- Each line goes on one statement at most (`commission_lines.statement_id`); the database
  refuses to move it once it is on one.
- **Idempotent (X-06).** Running the command again for the same month adds nothing: no
  second statement (unique on distributor and month) and no line counted twice. Each
  distributor's statement is written in its own transaction, so a failure leaves no
  half-made statement and a rerun picks up the rest.
- Pending commission never goes on a statement. It goes on the statement for the month it is
  verified in.
- **Open question:** a line verified in a month whose statement was already made (for
  example, verified at 23:59 on the last day but stored after the run) **rolls into the next
  statement**, because a made statement never changes. Issue #51 doesn't say; confirm this is
  what Eyecon wants.
- This counts differently from `GET /api/distributor/stats`, which puts commission in the
  month the sale was sold, to match screenings and sales. A late-verified sale's commission
  shows in the stats for its sale month and on the statement for its verified month.

A statement looks like this:

```json
{
  "id": 4,
  "month": "2026-11",
  "line_count": 7,
  "total_pesewas": 6500,
  "created_at": "2026-12-01T01:00:02.000000Z"
}
```

### GET /api/distributor/statements

The signed-in distributor's own statements, newest month first, not paginated (one per month).
`data` is `[]` when there are none. `this_month` is commission on no statement yet (D-32):

```json
{
  "data": [ { "id": 4, "month": "2026-11", "line_count": 7, "total_pesewas": 6500, "created_at": "2026-12-01T01:00:02.000000Z" } ],
  "this_month": { "month": "2026-12", "verified_pesewas": 3000, "pending_pesewas": 1000 }
}
```

- `verified_pesewas`: verified and on no statement yet. It goes on this month's statement.
- `pending_pesewas`: waiting for a person to review a quality flag on the sale, whatever
  month it was sold in.
- `403` for an admin.

### GET /api/distributor/statements/{id}

One of the signed-in distributor's statements, with `lines`: the commission lines it adds up,
oldest verified first.

```json
{
  "data": {
    "id": 4, "month": "2026-11", "line_count": 1, "total_pesewas": 1000,
    "created_at": "2026-12-01T01:00:02.000000Z",
    "lines": [
      {
        "id": 31, "sale_id": "9b1c…", "kind": "sale", "amount_pesewas": 1000,
        "sold_at": "2026-11-09T14:20:00.000000Z", "verified_at": "2026-11-09T14:21:05.000000Z"
      }
    ]
  }
}
```

`kind` is `sale` (a first pair) or `second_pair`. `403` when it belongs to another
distributor, `404` when it does not exist.

### DELETE /api/admin/customers/{id}/personal-data

Deletes a customer's personal data on their request (C-09): their **name and phone number**
are removed for good, and the phone can no longer find them. The customer row stays, with
its screenings, sales and referrals, so statistics still count them. Date of birth, sex and
language are kept for those statistics.

- `204` with no body. Deleting again does nothing and still returns `204`.
- `404` when there is no customer with this id.
- The audit log records who did it and when (`action: updated`, `entity_type: customers`,
  `new_values: { "personal_data_deleted_at": "…" }`), never the deleted values.
- Afterwards `customer.name` and `customer.phone` are `null` wherever a customer appears,
  e.g. in referrals. The same phone can register as a new customer.

**Automatic deletion (X-16).** `php artisan customers:anonymise-expired` runs daily and does
the same for every customer not screened for `CUSTOMER_RETENTION_DAYS` days (counted from
registration for a customer never screened). The period is an open question (Q-29), so the
job does nothing until the variable is set.


### GET /api/admin/screenings/{id}

Any screening in full, for an admin to inspect it (A-36). `id` is the screening's UUID.

- `distributor`: `id` and `full_name`.
- `customer`: `id`, `name` (`null` once their personal data is deleted), `date_of_birth`
  and `sex`. **Never the phone number** (X-14).
- The result: the server's `outcome`, `outcome_reason` and `fit_power`, next to what the
  phone showed (`provisional_outcome`, `provisional_reason`, S-73).
- What the phone recorded: `started_at`, `ended_at`, `step_times` (step → when it
  started), `calibration`, `brightness_confirmed`, `ambient_lux`, the string checks,
  `red_flag_answers`, `fit_attempts`, `recommended_power`, `chosen_power`, and `symbols`:
  every symbol shown, in order, with what was shown and answered.
- `quality_flags`: what the integrity checks raised about it, in the shape below.

`404` for an unknown screening.

### GET /api/admin/quality-flags

The integrity flags for an admin to review (A-44, S-108 to S-116), newest first, 50 a page.
Filters, all optional: `distributor_id`, `type` (see `docs/architecture.md` > Integrity
flags), and `from` / `to` (`YYYY-MM-DD`, whole days, on the day the flag was raised).

```json
{
  "data": [
    { "id": 12, "type": "too_fast", "detail": { "duration_ms": 15000, "min_screening_ms": 20000 },
      "distributor": { "id": "6f1c…", "full_name": "Kofi Asante" },
      "screening_id": "0b6f…", "created_at": "…" }
  ],
  "links": { "…": "…" }, "meta": { "current_page": 1, "total": 1, "…": "…" }
}
```

- `screening_id` is `null` for a flag about a distributor's pattern rather than one screening
  (`too_many_registrations`, `shared_device`, `high_abandon_rate`).
- `detail` holds the numbers that raised it, never a name or phone.
- A flag never changed an outcome or blocked a sale. A flagged sale's commission is `pending`
  (#47); there is no way yet to mark a flag reviewed.

### GET /api/admin/metrics/usage

How the programme is doing (A-29 to A-33), for the analytics screens (#113). Counts only: no
names or phone numbers. Days are whole days in Ghana time (UTC).

Query, all optional:

- `from`, `to`: `YYYY-MM-DD`, not in the future, at most 366 days. Default: the last 30
  days, today included. The 7- and 30-day activity counts and attrition end on `to`.
- `region_id`: only distributors in this region, and their screenings, customers and sales.
- `format`: `json` (the default) or `csv` (A-35).

```json
{
  "data": {
    "period": { "from": "2026-11-07", "to": "2026-12-06", "region_id": null },
    "active_distributors": { "last_7_days": 12, "last_30_days": 18, "registered": 25 },
    "screenings": {
      "total": 240,
      "per_distributor_per_day": 3.2,
      "by_day": [{ "date": "2026-11-07", "screenings": 8, "distributors": 3 }, "…"]
    },
    "customers": { "unique_screened": 221, "registered": 205 },
    "attrition": { "active_before": 16, "lost": 2, "rate": 0.13 },
    "sales": { "first_pair": 96, "second_pair": 7 }
  }
}
```

| Field | Means |
| --- | --- |
| `active_distributors` | A-29. Distributors who **screened at least one person** in the 7 or 30 days ending on `to`. `registered` is distributor accounts active now, whether or not they have screened |
| `screenings.per_distributor_per_day` | A-30. Screenings in the period ÷ the days distributors screened (one per distributor per day they screened). `null` with no screenings |
| `screenings.by_day` | Every day of the period, oldest first, zeros included: screenings started that day and how many distributors screened |
| `customers` | A-31. `unique_screened`: different people screened in the period. `registered`: customers registered in it |
| `attrition` | A-32. Of the distributors who screened in days 31 to 60 before `to` (`active_before`), how many screened no one in the last 30 days (`lost`), and `lost / active_before` as `rate` (0 to 1, `null` when no one was active before) |
| `sales` | A-33. Sales in the period: a customer's first pair, and second pairs (D-29) |

`422` for an invalid date, `to` before `from`, a date in the future, a period over 366 days,
an unknown region or an unknown `format`.

**CSV (A-35).** `?format=csv` downloads the same numbers as
`usage-metrics-{from}-to-{to}.csv`, with two columns, `metric` and `value`, one row per number.
Names are the JSON paths, and the daily series is named by day:

```csv
metric,value
period.from,2026-11-07
period.to,2026-12-06
period.region_id,
active_distributors.last_7_days,12
screenings.per_distributor_per_day,3.2
screenings.by_day.2026-11-07.screenings,8
screenings.by_day.2026-11-07.distributors,3
sales.second_pair,7
```

`null` is an empty cell. Every metric view to come exports the same way
(`App\Metrics\MetricsCsv`).

### GET /api/admin/metrics/dprize

The numbers the D-Prize report needs (A-34). Admin only. Counts only: no names or phone numbers.
Same query as `/api/admin/metrics/usage` (`from`, `to`, `region_id`, `format`), same defaults
and the same `422`s. The screening and sales totals come from the same code as the usage view
(`App\Metrics\UsageMetricsQuery`), so the two always agree.

```json
{
  "data": {
    "period": { "from": "2026-11-07", "to": "2026-12-06", "region_id": null },
    "delivery_points": { "open": 22, "selling": 15 },
    "distributors_trained": { "in_period": 3, "to_date": 25 },
    "hub_attrition": { "trained": 20, "stopped": 4, "rate": 0.2, "stopped_after_days": 30 },
    "demand_building": { "activities": 6, "activity_people_reached": 840, "sms_sent": 120, "sms_people_reached": 95 },
    "screenings": {
      "total": 240,
      "people": 221,
      "people_by_outcome": { "buy": 110, "refer": 31, "blocked": 4, "no_correction_needed": 60, "incomplete": 14, "not_scored": 2 }
    },
    "sales": { "people": 98, "first_pair": 96, "second_pair": 7 },
    "referrals": { "made": 31, "completed": 12 }
  }
}
```

| Field | Means |
| --- | --- |
| `delivery_points` | `open`: distributors who can sell, one point each: an active account, trained on or before `to`. `selling`: distributors who sold at least one pair in the period |
| `distributors_trained` | A-03. Training dates in the period, and on or before `to`, whatever the account's status now |
| `hub_attrition` | Of the distributors trained at least `stopped_after_days` days before `to` (`trained`), how many have stopped (`stopped`): their account is deactivated, or they screened no one in the `stopped_after_days` days ending on `to`. Someone trained more recently isn't judged yet. `rate` is `stopped / trained`, `null` when no one is judged |
| `demand_building` | A-37 outreach held in the period and the sum of its estimated `people_reached`. With `region_id`, only outreach logged in that region (outreach with no region counts only in the all-regions view). `sms_sent`: demand-building SMS to customers with status `sent` in the period; `sms_people_reached`: the different customers they went to |
| `screenings` | `total`: screenings started in the period. `people`: different people screened. `people_by_outcome`: each person once, by the **server's** outcome (S-69) of their latest screening in the period, never the phone's provisional one; sums to `people`. `not_scored` is a screening stored before server scoring |
| `sales` | A-33, D-29. `people`: different customers who bought; `first_pair` and `second_pair`: pairs sold |
| `referrals` | A-45. `made`: referrals raised in the period. `completed`: of those, how many an admin has closed as completed so far |

**Open definitions (Q-24).** The requirements don't pin these down yet; the numbers live in
`server/config/metrics.php` (`dprize`) so the team can change them without code:

- `stopped_after_days` (default 30): how long without a screening before a trained distributor
  counts as stopped.
- `demand_sms_templates` (default `second_pair_offer`): which SMS templates count as
  demand-building. Receipts, referral notes, reminders and aftercare don't.
- "Delivered" SMS means `sent` (the provider accepted it): we receive no delivery reports.
- A deactivation counts by the account's status now; there is no history of when it changed.

**CSV (A-35).** `?format=csv` downloads `dprize-metrics-{from}-to-{to}.csv`, in the same
`metric,value` shape as the usage view, e.g. `hub_attrition.rate,0.2`.

### Demand-building activities: /api/admin/demand-activities

Outreach that builds demand for screenings, e.g. a talk at a market or after a church service
(A-37). Admins log it and list it.

| Method | Path | Does |
| --- | --- | --- |
| GET | `/api/admin/demand-activities` | Most recent first, 50 a page. Optional `from` / `to` (`YYYY-MM-DD`, on the day held) and `region_id` |
| POST | `/api/admin/demand-activities` | Log one; `201` with it |

```json
{ "held_on": "2026-12-05", "region_id": 3, "area": "Makola market",
  "people_reached": 120, "description": "Talk at the market entrance" }
```

- `held_on`: the day, not in the future.
- `area`: where, as people name it (up to 120 characters). `region_id` is optional, for when
  it was in a programme region.
- `people_reached`: an estimate, a whole number from 0.
- `description`: optional, up to 1000 characters.

Returned with `id`, `region` (`{ "id", "name" }` or `null`), `recorded_by` (the admin who logged
it, from the sign-in) and `created_at`. Logging is in the audit log.

### GET /api/admin/price-settings

The money values sales, commission and stock credit use (A-15, A-16, A-17, A-59).

```json
{
  "data": {
    "retail_price_pesewas": 5000,
    "sale_commission_pesewas": 1000,
    "second_pair_commission_pesewas": 500,
    "unit_cost_pesewas": 2500,
    "updated_at": "2026-12-04T10:00:00.000000Z"
  }
}
```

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

### GET /api/protocol/active

The protocol screenings run under now (A-13): every number the screening uses. The phone
reads it before screening and records `version` with each screening; the server scores
with the same version. Both admins and distributors may call it.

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
reviewed. The same defaults are in `apps/distributor/src/screening/protocol.ts`.

All endpoints return JSON. Every endpoint except `/api/health` requires a Supabase access
token (`Authorization: Bearer <token>`). Roles are checked on the server for every request.
Sign-in happens directly with Supabase, not through this API (see `docs/auth.md`).

| Method | Path | Role | Purpose |
| --- | --- | --- | --- |
| POST | `/api/distributor/screenings` | distributor | Submit raw symbol records; the server scores and stores them once |
| POST | `/api/distributor/sales` | distributor | Sell one pair against your same-day BUY screening |
| GET | `/api/stock/mine` | distributor | Own stock by lens power |
| POST | `/api/allocations/{id}/confirm` | distributor | Confirm receipt, enter quantities |
| GET | `/api/referrals/mine` | distributor | Open referrals assigned to me |
| POST | `/api/distributor/walk-aways` | distributor | A customer left because their power was out of stock |
| POST | `/api/distributor/sync` | distributor | The offline queue in one call, with a result per record |
| GET | `/api/distributor/stats` | distributor | My screenings, sales, walk-aways and earnings, this month and last |
| GET | `/api/distributor/statements` | distributor | My monthly commission statements, and this month's verified vs pending |
| GET | `/api/admin/screenings/{id}` | admin | Any screening in full |
| GET | `/api/admin/quality-flags` | admin | Quality flags, filtered by distributor, type and date |
| GET | `/api/admin/metrics/usage` | admin | Usage metrics for a period, optionally one region |
| GET | `/api/admin/metrics/dprize` | admin | The D-Prize metric set for a period, optionally one region |

## POST /api/distributor/screenings

The only way a screening enters the system (S-93). The phone sends **what it observed**,
field names in snake_case. It never sends a correctness value or an outcome (S-69): an
`outcome`, `outcome_reason`, or a symbol's `correct` / `is_correct` is refused with `422`.

```json
{
  "id": "0b6f…",
  "idempotency_key": "9d2c…",
  "customer_id": 42,
  "protocol_version": "1.0.0",
  "calibration": {
    "px_per_mm": 11.4, "dpr": 3, "screen_width": 412, "screen_height": 915,
    "user_agent": "…", "calibrated_at": "2026-12-06T09:00:00Z", "smallest_drawable_index": 13
  },
  "started_at": "2026-12-06T10:00:00Z",
  "ended_at": "2026-12-06T10:03:00Z",
  "step_times": { "consent": "2026-12-06T10:00:00Z", "near": "2026-12-06T10:01:30Z" },
  "brightness_confirmed": true,
  "ambient_lux": 320,
  "distance_string_confirmed": true,
  "near_string_confirmed": true,
  "red_flag_answers": [{ "question": "sudden_vision_loss", "answer": false }],
  "symbols": [
    { "sequence": 1, "phase": "near", "level_index": 10, "n": "N8", "logmar": 0.4,
      "eye": "both", "pinhole": false, "lens_power": null, "shown": "up", "answered": "up",
      "response_ms": 1840, "stroke_device_px": 9.2, "shown_at": "2026-12-06T10:01:40Z" }
  ],
  "fit_attempts": [{ "power": 2.0, "clarity": "at" }],
  "recommended_power": 2.0,
  "chosen_power": 2.0,
  "ladder": { "smallest_passed_index": 9, "stop_reason": "failed_level" },
  "provisional": { "outcome": "BUY", "reason": "fit_confirmed" }
}
```

- A **distance** symbol has no ladder level (S-36 lists its fields without one), so the phone
  sends `level_index: null` for `phase: "distance"` (#210). A distance symbol with a level, or a
  near, practice or fit symbol without one (0 to 255), is refused with `422`. Sync (#36) sends
  the same.
- It maps one to one to the phone's `ScreeningRecord` (`apps/distributor/src/screening/types.ts`)
  in snake_case, with two changes: the customer is sent as `customer_id` (register them
  first), and `ambient_lux: "unknown"` is sent as `null`.
- `calibration`, `ended_at`, `ambient_lux`, `ladder`, `provisional`, `recommended_power`
  and `chosen_power` may be `null`; `symbols`, `step_times`, `red_flag_answers` and
  `fit_attempts` may be empty (e.g. a screening that stopped at the red-flag questions).
  Every key must be sent.
- `customer_id` must be a registered customer: yours, or a returning customer another
  distributor registered (D-40). The screening is yours either way. `protocol_version` must be a
  **published** version (A-13), not necessarily the active one, as an offline phone may
  have run the previous one.
- `ladder` and `provisional` are what the phone showed (S-73). They are stored to compare
  with the server's result and never trusted.

Responses:

- `201` with the stored screening:

  ```json
  { "data": { "id": "0b6f…", "idempotency_key": "9d2c…", "customer_id": 42,
    "protocol_version": "1.0.0", "started_at": "…", "ended_at": "…", "symbol_count": 1,
    "outcome": "BUY", "outcome_reason": "fit_confirmed", "fit_power": "2.00",
    "created_at": "…" } }
  ```

- `200` with the same body when this `idempotency_key` was already stored (S-106, X-06).
  Nothing new is stored, even if the retry's body differs.
- `409` when the key is already used by a different screening (another `id`, or another
  distributor's), or the `id` is already used under another key.
- `403` when your training has not been recorded yet (A-04).
- **`outcome` is the server's, and it replaces the phone's (S-105).** Show it instead of
  the phone's "pending check" result (S-73). It is `null` only for screenings stored
  before server scoring existed. A `REFER` also raises a referral for admins (S-26).
- `fit_power` is the lens power the server's fit check confirmed, for a `BUY`, and `null`
  otherwise. Sell that power (S-89).

**How the outcome is decided (S-101 to S-104).** The first rule that stops the screening
decides, in this order:

| Rule | Outcome | `outcome_reason` |
| --- | --- | --- |
| Age under 18 on the screening day, from the date of birth | BLOCKED | `under_18` |
| Age under the protocol's minimum age | REFER | `below_min_age` |
| Any red-flag question answered yes | REFER | `red_flag` |
| Fewer answers than the protocol's red-flag questions | INCOMPLETE | `red_flags_unanswered` |
| An eye failed every distance run it finished (eyes open, then pinhole) | REFER | `distance_va` |
| An eye has no finished distance run | INCOMPLETE | `distance_incomplete` |
| Near ladder (`docs/architecture.md`): not impaired | NO_CORRECTION_NEEDED | `not_impaired` |
| Near ladder: largest level failed | REFER | `no_level_passed` |
| Near ladder: stopped early, or the next level couldn't be drawn | INCOMPLETE | `incomplete_level`, `incomplete_render` |
| Impaired, and the age is in no row of the age table | REFER | `outside_age_table` |
| Impaired, a trial power in range read to the pass mark at the fit-check level and clear "at" the string | BUY | `fit_confirmed` |
| Impaired, finished fit tries but none confirmed | REFER | `no_fit` |
| Impaired, no finished fit try (e.g. the power wasn't in stock) | INCOMPLETE | `walk_away` |

## POST /api/distributor/sales

Records a sale of one pair of readers (D-26 to D-30, S-89, S-90). The server checks the
screening, never the phone (X-04).

```json
{
  "idempotency_key": "5e1a…",
  "screening_id": "0b6f…",
  "sold_power": 2.0,
  "payment_method": "mobile_money",
  "sold_at": "2026-12-06T14:05:00Z"
}
```

- `screening_id`: a screening **you** did, that the server scored `BUY` with reason
  `fit_confirmed`.
- `sold_at`: the phone's time of the sale. It must be **the same day as the screening**
  (Ghana time) and not before it started (D-26). A sale recorded offline and synced the next
  day is still accepted. A time more than 5 minutes ahead of the server's clock is refused.
- `sold_power`: a power you hold. One pair leaves your stock (D-27, D-28), written as a
  `sold` stock movement. It is normally the screening's `fit_power`. A different power is
  accepted, and raises a `power_mismatch` flag for an admin to review.
- `payment_method`: `cash` or `mobile_money` (D-30).

Responses:

- `201` with the sale. `recommended_power` is the screening's confirmed fit power (S-89):

  ```json
  { "data": { "id": "c41d…", "idempotency_key": "5e1a…", "screening_id": "0b6f…",
    "customer_id": 42, "recommended_power": "2.00", "sold_power": "2.00",
    "payment_method": "mobile_money", "second_pair": false,
    "commission": { "amount_pesewas": 1000, "status": "verified" },
    "sold_at": "…", "created_at": "…" } }
  ```

  `commission` is what you earn for the sale (X-05, A-49), created with it and only for you:
  the sale rate, or the second-pair rate when `second_pair` is `true`, as set when the sale
  was accepted (A-16, A-17). It is `verified` (earned) unless the sale or its screening raised
  a quality flag; then it is `pending` until a person has reviewed the flag.

  `second_pair` is `true` when the customer had already bought a pair, from any distributor
  (D-29, A-33, D-40). The server sets it; the phone never sends it.

- `200` with the same body when this `idempotency_key` was already stored (X-06). Nothing
  more leaves your stock.
- `409` when the screening already has a sale (one sale per screening), the key belongs to
  a different sale, or an admin hasn't set the commission rates yet (nothing is sold).
- `422` on the field at fault:
  - `screening_id`: not one of your screenings, or not a `BUY` with a confirmed fit
  - `sold_at`: not the screening's day
  - `sold_power`: you hold none of that power
  - `payment_method`: anything other than `cash` or `mobile_money`

## POST /api/distributor/walk-aways

Records the lens power a customer needed that you didn't have, so admins can see which powers
are missing where (D-31, S-88, A-28). Send the screening first: it must be **yours**, and the
server must have scored it INCOMPLETE with reason `walk_away`.

```json
{
  "idempotency_key": "7f3b…",
  "screening_id": "0b6f…",
  "lens_power": 2.25,
  "recorded_at": "2026-12-06T10:03:00Z"
}
```

- `lens_power`: the power the customer needed, from the protocol's range in 0.25 steps.
- `recorded_at`: the phone's time; a walk-away recorded offline may sync later.

Responses:

- `201` with `{ "data": { "id", "idempotency_key", "screening_id", "customer_id",
  "lens_power": "2.25", "recorded_at", "created_at" } }`.
- `200` with the same body when this `idempotency_key` was already stored (X-06).
- `409` when the screening already has a walk-away, or the key belongs to a different one.
- `422` on `screening_id` when it isn't your screening or wasn't scored a walk-away, and on
  any invalid field.

## POST /api/distributor/sync

The phone's offline queue in one call (D-37, X-03). It sends up to 50 queued customers,
screenings, sales and walk-aways **in the order they were made**, and gets back one result per
record, in the same order (D-39). A longer queue goes in several calls.

```json
{
  "records": [
    { "type": "customer", "key": "a1f0…",
      "data": { "phone": "024 123 4567", "name": "Ama Mensah", "date_of_birth": "1976-06-01",
                "sex": "female", "language": "en", "consent": true } },
    { "type": "screening", "key": "b2e1…",
      "data": { "id": "0b6f…", "idempotency_key": "9d2c…", "customer_key": "a1f0…", "…": "…" } },
    { "type": "sale", "key": "c3d2…",
      "data": { "idempotency_key": "5e1a…", "screening_id": "0b6f…", "sold_power": 1.5,
                "payment_method": "cash", "sold_at": "…" } }
  ]
}
```

- `type`: `customer`, `screening`, `sale` or `walk_away`.
- `key`: a UUID the phone gives each queued record, unique in the call. It comes back with the
  record's result, so the phone can match results to its queue.
- `data`: exactly the body of the record's own endpoint:
  [`POST /api/distributor/customers`](#post-apidistributorcustomers),
  [`/screenings`](#post-apidistributorscreenings), [`/sales`](#post-apidistributorsales) or
  [`/walk-aways`](#post-apidistributorwalk-aways).
  The same checks apply, so a sync never stores anything those endpoints would refuse.
- **A customer registered offline** has no server id yet. Their screening sends
  `customer_key`, the `key` of the customer's record earlier in the same call, instead of
  `customer_id`. Once a customer is accepted, use the `customer_id` from their result in
  later calls.
- A sale's or walk-away's `screening_id` is the screening's own `id`, so the screening can be
  in the same call (before it) or an earlier one.

`200`, whatever happened to the records:

```json
{
  "data": [
    { "key": "a1f0…", "type": "customer", "status": "accepted",
      "record": { "id": 42, "…": "…" }, "error": null },
    { "key": "b2e1…", "type": "screening", "status": "duplicate",
      "record": { "id": "0b6f…", "outcome": "BUY", "fit_power": "1.50", "…": "…" }, "error": null },
    { "key": "c3d2…", "type": "sale", "status": "rejected", "record": null,
      "error": { "code": "validation_failed", "message": "Some fields are not valid.",
                 "details": { "sold_power": ["Your stock holds only 0 pairs of this power."] } } }
  ]
}
```

| `status` | Meaning | What the phone does |
| --- | --- | --- |
| `accepted` | Stored now. `record` is what the record's own endpoint returns in `data`, e.g. a screening with the server's `outcome` (S-105) | Remove it from the queue |
| `duplicate` | Already stored, e.g. by an earlier sync whose answer was lost (X-06). Nothing new was stored; `record` is the stored one. For a customer: the phone was already registered, by you or another distributor (D-40). Their screenings in this call are attached to that customer | Remove it from the queue |
| `rejected` | Not stored. `error` is the API's error shape (below), with the status its own endpoint would have given: `validation_failed` (field errors in `details`, keyed by the record's own fields), `conflict` (e.g. the screening already has a sale) or `forbidden` (e.g. training not recorded, A-04) | Keep it and show it to the distributor. A screening whose `customer_key` names a rejected customer is rejected on `customer_key` |

- One rejection never stops the others, and each record is stored on its own: there is no
  all-or-nothing. Sending the whole queue again is always safe, since already-stored records
  come back as `duplicate`.
- A `422` for the whole call means the envelope itself is invalid: no records, more than 50, an
  unknown `type`, a repeated `key`, or a record without `data`. Nothing was stored.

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
