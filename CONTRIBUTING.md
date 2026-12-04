# How we work on ReaderOps

Two weeks, five people, one grade. These rules exist so we never block each other.

## Branches

`main` is protected. No direct pushes, no exceptions, including the person who
set up the repository.

Every branch starts from an issue (the ticket) and carries its number:

```
feat/<issue>-<short-thing>     feat/12-screening-ladder
fix/<issue>-<short-thing>      fix/31-sync-duplicate
docs/<issue>-<short-thing>     docs/7-api-reference
```

See `AGENTS.md` for the full coding rules (also followed by AI agents).

## Pull requests

- One PR per task from the issue board. Small PRs get reviewed; large ones rot.
- Every PR needs **one approving review from someone outside your workstream**.
  This is not bureaucracy — it is how we all survive the viva, where any of us can
  be asked about any part of the code.
- Fill in the PR template. "Fixes #12" in the body closes the issue automatically.
- CI must be green before merge.

## The schema

Laravel migrations in `server/database/migrations` are the only place the database is
defined. For now each of us develops against local Supabase in Docker (see README >
Database: local Supabase); the shared cloud project is updated from `main` only (README >
Database: Supabase cloud). If you change a
table, add a migration in the same PR. Never change tables by hand in Supabase Studio or
the dashboard — on
the Friday before the demo we will rebuild from migrations, and anything not in them
is gone.

## Things that must never be committed

- `.env`, API keys, database passwords
- Real customer data of any kind
- Anything generated: `vendor/`, `node_modules/`, build output

If you commit a secret by accident, tell the group immediately. Rotating a key is
five minutes; a key sitting in git history for a week is a different problem.

## Code rules we actually enforce

- Every database query goes through a prepared statement. No exceptions, no string
  interpolation into SQL, ever.
- Every state-changing form carries a CSRF token.
- The server decides screening outcomes. The client sends observations only —
  never a result, never a boolean the server could have computed itself.
- `screenings` and `screening_trials` are append-only. No UPDATE, no DELETE.

## The audit log

Every create, update and delete of an admin-managed record is written to `audit_logs`:
who did it, what changed (before and after), and when (X-07). Admins search it with
`GET /api/admin/audit-logs` (A-55). Nobody can change it: the database rejects any
UPDATE or DELETE on that table (A-56).

To audit a model, add the trait. Nothing else is needed:

```php
use App\Models\Concerns\Auditable;

class Region extends Model
{
    use Auditable;
}
```

- The user is whoever is signed in for the request; it is `null` for seeders and jobs.
- Only the fields that changed are logged on update. Fields in the model's `$hidden` and
  the timestamps are never logged, so hide anything that must not be copied (a PIN hash,
  a phone number).
- Bulk queries (`Region::where(...)->update(...)`) skip model events and are **not**
  logged. Load the models and save them one by one when the change must be audited.
- Test it like `tests/Feature/AuditableTest.php`: make the change, then assert the
  `audit_logs` row.

## How we test (server)

Every endpoint gets a feature test and every scoring rule gets a unit test (AGENTS.md).
CI runs the whole suite on every pull request, and a red build is not merged.

**Run them** from `server/`:

```bash
php artisan test                         # everything
php artisan test --filter=HealthTest     # one class (or one test method name)
```

### Where tests go

| Kind | Folder | Base class | Use it for |
| --- | --- | --- | --- |
| Feature | `tests/Feature/` | `Tests\TestCase` | Anything through HTTP or the database: endpoints, middleware, policies |
| Unit | `tests/Unit/` | `PHPUnit\Framework\TestCase` | Pure logic with no Laravel app: scoring rules, the ladder, helpers |

### Examples to copy

- Endpoint: `tests/Feature/HealthTest.php`. Call it with `getJson` / `postJson`,
  assert the status and the exact JSON.
- Database: `tests/Feature/TestDatabaseTest.php`. `use RefreshDatabase;`, build data
  with factories, assert with `assertDatabaseHas` / `assertDatabaseCount`.
- Pure logic: `tests/Unit/RedactorTest.php`. Plain PHPUnit, with a `#[DataProvider]`
  for many cases.
- Errors: `tests/Feature/ApiErrorShapeTest.php`. Every failure must have the
  `{ error: { code, … } }` shape (`docs/api.md` > Errors).

### Signed-in requests

Protected routes use the `auth.supabase` middleware (`docs/auth.md`). In a test, sign in
with a helper from `tests/TestCase.php`. There's no real Supabase, and the request still
goes through every real check:

```php
use RefreshDatabase;

$admin = $this->actingAsAdmin();             // creates an active admin profile
$distributor = $this->actingAsDistributor(); // or an active distributor
$this->actingAsProfile($profile);            // any profile you built with the factory

$this->getJson('/api/me')->assertOk();
```

The helpers sign a real ES256 token with a test key and fake Supabase's key endpoint. To
test a bad token, build one with `supabaseToken([...claims])`, e.g.
`supabaseToken(['exp' => time() - 1])`. Every outgoing HTTP call in a test must be faked:
`Http::preventStrayRequests()` is on for all tests.

**Naming:** class `<Thing>Test` (`ScreeningSyncTest`). Method names say the
behaviour in a sentence:
`test_a_sale_is_refused_without_a_buy_screening`, not `test_sale_2`. Cite the requirement
ID in the class doc block when there is one (`S-62: …`).

**The database:** tests always run on **in-memory SQLite**, never Supabase. Each test
starts from an empty, freshly migrated database. `phpunit.xml` forces this even if your
shell exports `DB_*`, and `tests/TestCase.php` stops the run before any migration if the
connection is anything else, because `RefreshDatabase` drops every table. Don't remove
either safeguard. Keep migrations portable so they run on SQLite. A Postgres-only
statement must be skipped on SQLite and explained, like
`database/migrations/*_revoke_supabase_api_access_to_public_schema.php`.

Never call the network or real services in a test. Fake them (`Http::fake()`,
`Mail::fake()`, `DB::shouldReceive(...)`) as `HealthTest` does for a database outage.

## AI agent guidelines (server)

`server/CLAUDE.md` and `server/AGENTS.md` are **generated** by
[Laravel Boost](https://laravel.com/docs/boost), so don't edit them by hand. To change what
agents are told about the server:

1. Edit or add a file in `server/.ai/guidelines/`. `readerops.md` holds our project
   rules. A file with the same path as a Boost guideline (e.g. `php/core.blade.php`)
   replaces it. These are Blade files, so avoid `@word` and `{{ }}` in plain text.
2. Regenerate from `server/`: `php artisan boost:install --guidelines --no-interaction`.
3. Commit the guideline change and the regenerated files together.

The root `AGENTS.md` always wins over these guidelines.

## Commit messages

Present tense, says what changed:

```
Add server-side scoring for the trial ladder
Fix duplicate sale on retried sync
```

Not `update`, not `fixes`, not `asdf`.
