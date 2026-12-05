# ReaderOps

A near-vision screening and distribution system for ready-made reading glasses.

Distributors run a standardised near-vision screening on their own phone, sell only
against a screening the **server** has scored, and every sale, referral and commission
is tied to a named customer. Built for CS341 Web Technologies, Ashesi University,
Semester 1 2026/2027.

---

## What it does

| Part | What it is |
| --- | --- |
| Distributor PWA | Installable web app, works with no network, queues and syncs |
| Screening | Tumbling-E near-vision test, card-calibrated, scored server-side |
| Stock | Per-distributor inventory by lens power, allocation and confirmation |
| Sales | A sale cannot exist without a screening the server scored as BUY |
| Referrals | Raised automatically, tracked until closed |
| Admin dashboard | Usage, quality flags, commissions, programme metrics |

The screening protocol is adopted from published clinical sources, not invented.
See `docs/test-protocol.md`.

> ReaderOps identifies people who may benefit from ready-made reading glasses, and
> refers everyone else to an eye care professional. It does not diagnose eye conditions.

---

## Stack

| Part | Tech |
| --- | --- |
| `apps/distributor/` | Next.js 16 (TypeScript, App Router, Tailwind): the distributor PWA, at `app.<domain>` |
| `apps/admin/` | Next.js 16: the admin dashboard for desktop, at `admin.<domain>` |
| `packages/ui`, `packages/core` | Shared design system and client logic, used by both apps |
| `server/` | Laravel 13 (PHP 8.5): API, server-side scoring, integrity flags |
| Database | Supabase (Postgres 17): local in Docker for development, the shared **ReaderOps** cloud project for the team |

---

## Running it locally

Requirements: Node 24+, PHP 8.5 with `pdo_pgsql` (check with `php -m | grep pdo_pgsql`),
Composer, Docker (Docker Desktop or OrbStack) and the
[Supabase CLI](https://supabase.com/docs/guides/local-development/cli/getting-started)
(`brew install supabase/tap/supabase`).

```bash
git clone https://github.com/Sasy2/readerops.git
cd readerops

# 1. Database: local Supabase in Docker (Docker must be running)
cd server
supabase start            # first run downloads the images and takes a few minutes

# 2. Server (Laravel) → http://localhost:8000
composer install
cp .env.example .env      # DB_* already point at local Supabase
php artisan key:generate
supabase status           # copy the Secret / service_role key into SUPABASE_SERVICE_ROLE_KEY in .env
php artisan migrate
php artisan serve

# 3. Client apps (Next.js), from the repo root, in two more terminals
cd ..                                       # back to the repo root
npm install                                 # one install for both apps and the shared packages
cp apps/distributor/.env.example apps/distributor/.env.local
cp apps/admin/.env.example apps/admin/.env.local
# In both: NEXT_PUBLIC_API_URL=http://127.0.0.1:8000,
# NEXT_PUBLIC_SUPABASE_URL=http://127.0.0.1:54321, NEXT_PUBLIC_SUPABASE_ANON_KEY = the
# Publishable / anon key from `supabase status`
npm run dev:distributor                     # → http://localhost:3000
npm run dev:admin                           # → http://localhost:3001
```

`CLIENT_URL` in `server/.env` must list both apps: `http://localhost:3000,http://localhost:3001`.
More on the client apps, the shared packages and deploying each app: [`docs/client.md`](docs/client.md).

Check it worked: `php artisan migrate:status` lists the migrations as `Ran`.

Never commit `.env` / `.env.local`, and never put the Supabase service role key in `apps/` or `packages/`.

### Database: local Supabase

`server/supabase/config.toml` defines the local stack. Laravel migrations define the
schema; Supabase seeding is off.

| What | Where |
| --- | --- |
| Postgres | `postgresql://postgres:postgres@127.0.0.1:54322/postgres` |
| Supabase API (auth, REST) | <http://127.0.0.1:54321> |
| Studio (browse tables) | <http://127.0.0.1:54323> |
| Mailpit (local emails) | <http://127.0.0.1:54324> |

These local URLs, passwords and keys are the same on every machine and are not secrets.

Everyday commands, run in `server/`:

```bash
supabase start                 # start the database (after a reboot or Docker restart)
supabase stop                  # stop it, keep the data
supabase status                # show URLs and keys
php artisan migrate:fresh      # wipe your local tables and rerun every migration
```

Troubleshooting:

- `Cannot connect to the Docker daemon`: start Docker Desktop / OrbStack, then retry.
- `toomanyrequests: Rate exceeded` while pulling images: wait, the CLI retries and falls
  back to another registry by itself. Run `supabase start` again if it gives up.
- Port already in use (54321–54324): another Supabase project is running; `supabase stop`
  it, or `docker ps` to find what holds the port.
- Laravel cannot connect: check `supabase status` shows the database running and that
  `.env` has `DB_PORT=54322` and `DB_SSLMODE=disable`.
- `curl localhost:8000` hangs but `curl 127.0.0.1:8000` works: another app holds port
  8000 on IPv6 (`lsof -nP -iTCP:8000 -sTCP:LISTEN` shows which). Use `127.0.0.1`, close
  that app, or run `php artisan serve --port=8001`.

### API docs (Swagger)

With `php artisan serve` running:

- Swagger UI: <http://127.0.0.1:8000/docs/api> (try requests from the browser; click
  "Authorize" and paste a Supabase access token for protected endpoints)
- OpenAPI spec: <http://127.0.0.1:8000/docs/api.json>
- Health check: `curl http://127.0.0.1:8000/api/health` → `{"status":"ok","database":"ok"}`
  (503 with `"database":"error"` when the database is unreachable)

The docs are open in `local` and `staging` and closed in production.

The docs are generated from the code by [Scramble](https://scramble.dedoc.co), so there
are no hand-written annotations. Every endpoint must show up correctly, and reviewers
check `/docs/api` before approving:

- Routes go in `server/routes/api.php` (served under `/api`). Every `/api` response is JSON.
- Validate input with a **Form Request**: its rules become the request body and the 422 response.
- Return data through an **API Resource**: it becomes the response schema.
- Give each controller method a **PHPDoc summary** (first line = title, then a
  description). Mark public endpoints `@unauthenticated`; everything else requires a
  bearer token.
- CI runs `php artisan scramble:export --fail-on-unknown`, so an endpoint whose types
  Scramble cannot work out fails the build.
- Scramble reads model columns **from the database** to type API Resources, so generating
  the docs needs a reachable, migrated database: your local Supabase, or in CI a throwaway
  SQLite file the workflow migrates first.

### Who can call the API (CORS, HTTPS, rate limit)

Set in `server/.env`:

| Setting | Default | What it does |
| --- | --- | --- |
| `CLIENT_URL` | `http://localhost:3000,http://localhost:3001` | The browser origins allowed to call `/api`, comma-separated: the distributor app and the admin app (#161), plus e.g. a staging client |
| `API_RATE_LIMIT_PER_MINUTE` | `60` | Requests per minute per signed-in user, or per IP when signed out. Over it: `429` with `Retry-After` |
| `TRUSTED_PROXIES` | empty | Production only: the IPs of the proxy in front of the API, or `*` |
| `SMS_INBOUND_SECRET` | empty | Shared secret the SMS provider sends to `POST /api/sms/inbound` (STOP replies, C-07). Empty: the webhook refuses every request. Generate with `openssl rand -hex 32` |
| `SMS_INBOUND_RATE_LIMIT_PER_MINUTE` | `30` | Requests per minute per IP to the SMS webhook, on top of `API_RATE_LIMIT_PER_MINUTE` |

In production (`APP_ENV=production`), plain HTTP is redirected to HTTPS with a `308`,
which keeps POSTs as POSTs. If the host ends HTTPS at a proxy or load balancer, set
`TRUSTED_PROXIES`. Without it, every request looks like HTTP and redirects forever.
Never set it when there's no proxy, because clients could then fake their IP.

### Database: Supabase cloud

The team's shared database is the **ReaderOps** project in the **ReaderOps Org** on
Supabase (Postgres 17, region eu-west-1, project ref `hbaksbcnmbrcckgahyof`). Ask the
project owner to invite you to the organisation.

**Day-to-day development stays on local Supabase** (`server/.env`). Cloud settings live in
a second file, `server/.env.cloud`. Laravel uses it only when a command gets `--env=cloud`,
so you never switch files back and forth.

**Connect to cloud (once per machine):**

1. Copy your local settings: `cd server && cp .env .env.cloud`. `.env.cloud` is
   gitignored, like `.env`.
2. In `.env.cloud`, replace the database and Supabase lines with the cloud values (the
   commented cloud block in `.env.example` shows them):

   | Setting | Value | Where to find it |
   | --- | --- | --- |
   | `DB_HOST` | e.g. `aws-1-eu-west-1.pooler.supabase.com` | Dashboard > **Connect** > **Session pooler**. Copy it exactly, and don't use "Direct", which needs IPv6 |
   | `DB_PORT` | `5432` | |
   | `DB_USERNAME` | `postgres.hbaksbcnmbrcckgahyof` | |
   | `DB_PASSWORD` | the database password | From the project owner, shared privately |
   | `DB_SSLMODE` | `require` | |
   | `SUPABASE_URL` | `https://hbaksbcnmbrcckgahyof.supabase.co` | |
   | `SUPABASE_SERVICE_ROLE_KEY` | the secret key (`sb_secret_…`) | Project Settings > **API Keys**. Server only |

3. Check the connection: `php artisan db:show --env=cloud`.

**Keep cloud migrated:** after a pull request with a new migration is merged to `main`,
pull `main` and run:

```bash
php artisan migrate:status --env=cloud   # what has run, what is pending
php artisan migrate --env=cloud          # run the pending migrations
```

Run new migrations on local first. Only run them on cloud from `main`, never from a
feature branch, so cloud never holds a table that isn't merged. Never edit cloud tables
in the dashboard: migrations are the only source of the schema.

`Migration table not found` from `migrate:status --env=cloud` means you're connected but
nothing has run yet. Connection errors look like `password authentication failed` or
`could not translate host name`.

**Client:** point `NEXT_PUBLIC_SUPABASE_URL` and `NEXT_PUBLIC_SUPABASE_ANON_KEY` at the
cloud project's URL and publishable key (Project Settings > API Keys) to use cloud. Local
data is not copied to cloud: test data comes from migrations and seeders.

### Deploying the API (Render)

The API runs on [Render](https://render.com) as a Docker image built from
[`server/Dockerfile`](server/Dockerfile). Render has no PHP runtime, so Docker it is (#242).
Every push to `main` deploys, and every start runs
[`server/docker/start.sh`](server/docker/start.sh):

1. `php artisan migrate --force`: brings the **cloud database** up to date. Because Render
   only deploys `main`, cloud only ever gets merged migrations. If a migration fails, the
   new version never starts and Render keeps the previous one running.
2. Caches the config and routes, then starts Apache on Render's `$PORT`.

CI builds the same image on every pull request and checks that `/api/health` answers, so a
broken Dockerfile fails the PR, not the deploy.

**Create the service (project owner, once):** Render dashboard > **New** > **Web Service** >
connect `Sasy2/readerops`, then:

| Setting | Value |
| --- | --- |
| Branch | `main` |
| Root Directory | `server` |
| Language | Docker (Render finds `server/Dockerfile`) |
| Health Check Path | `/api/health` (Advanced) |

**Environment variables** (Render > the service > **Environment**). Secrets are typed here
only, never committed. The image already sets `APP_ENV=production`, `APP_DEBUG=false`,
logs to stderr (shown in Render's **Logs**), and file cache and sessions.

| Variable | Value | Where to find it |
| --- | --- | --- |
| `APP_KEY` | `base64:` followed by 32 random bytes in base64 | Run `echo "base64:$(openssl rand -base64 32)"` in Git Bash. Secret; never change it once live |
| `APP_URL` | the service address, e.g. `https://readerops-api.onrender.com` | Render, top of the service page |
| `CLIENT_URL` | both app addresses, comma-separated | The two Vercel projects' domains (docs/client.md > Deploying) |
| `TRUSTED_PROXIES` | `*` | Render ends HTTPS at its proxy. Without this, the HTTPS redirect loops |
| `DB_CONNECTION` | `pgsql` | |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE` | the cloud values | The table in [Database: Supabase cloud](#database-supabase-cloud), with `DB_DATABASE=postgres`. Use the **Session pooler** host: Render has no IPv6 |
| `SUPABASE_URL` | `https://hbaksbcnmbrcckgahyof.supabase.co` | |
| `SUPABASE_SERVICE_ROLE_KEY` | the secret key (`sb_secret_…`) | Supabase > Project Settings > API Keys. Secret |

Then, in **both** Vercel projects, set `NEXT_PUBLIC_API_URL` to the service address and
redeploy them. Check it works: `https://<service>.onrender.com/api/health` returns
`{"status":"ok","database":"ok"}`.

On Render's free plan the service sleeps after 15 minutes without requests, and the next
request waits up to a minute while it starts (and migrates). Fine for testing; a paid plan
keeps it awake for field use.

Build and run the image locally (needs Docker): `docker build -t readerops-api server`, then
`docker run -p 8080:8080 --env-file server/.env.cloud readerops-api` and open
<http://localhost:8080/api/health>.

---

## Repository layout

```
apps/
  distributor/  Next.js PWA for distributors (app.<domain>)
  admin/        Next.js dashboard for admins (admin.<domain>)
packages/
  ui/           shared design tokens and components
  core/         shared client logic (API client, auth, phone numbers)
server/      Laravel app (API, scoring, migrations for the Supabase database)
docs/        architecture, API reference, test protocol
```

---

## How we work

Read `CONTRIBUTING.md` before your first commit. Short version:

- `main` is protected. Nobody pushes to it directly.
- Branch per task: `feat/screening-ladder`, `fix/sync-duplicate`
- Every pull request needs one review from someone outside your workstream
- Laravel migrations in `server/database/migrations` are the only place the schema is defined

---

## Team

| Name | Workstream | GitHub |
| --- | --- | --- |
| | Screening front end | |
| | API and data | |
| | Stock, sales, commission | |
| | Dashboard and metrics | |
| | Security, deployment, docs | |

Everyone reviews pull requests outside their own workstream. In the viva any of us
can be asked about any part of this repository.

---

## Documentation

- [Architecture](docs/architecture.md)
- [API reference](docs/api.md)
- [Auth](docs/auth.md): sign-in, tokens, roles and accounts
- [Test protocol](docs/test-protocol.md) — the clinical specification and its sources
