# AGENTS.md

Rules for any AI coding agent (Claude Code, Copilot, Cursor, etc.) working in this repo.
Read this before making changes. Product requirements live in the ReaderOps User
Requirements doc; cite requirement IDs (A-, D-, S-, C-, X-) when you implement them.

## Project at a glance

| Part | Stack | Notes |
| --- | --- | --- |
| `apps/distributor/` | Next.js 16 (TypeScript, App Router, Tailwind), npm workspace | The distributor PWA, deployed on its own domain. Next 16 has breaking changes: read `apps/<app>/AGENTS.md` and the docs in `node_modules/next/dist/docs/` before writing Next code |
| `apps/admin/` | Next.js 16, npm workspace | The admin dashboard (desktop, no PWA), deployed on its own domain |
| `packages/ui`, `packages/core` | TypeScript source, no build step | Shared design tokens and components, and shared client logic. Both apps import them by name (`@readerops/ui/…`, `@readerops/core/…`). See `docs/client.md` |
| `server/` | Laravel 13, PHP 8.5 | REST API, server-side scoring, integrity flags |
| Database | Supabase (Postgres 17) | Local Supabase in Docker for development (`server/supabase/`); the shared **ReaderOps** cloud project, migrated with `php artisan migrate --env=cloud` from `main` (README > Database: Supabase cloud). Schema changes only via Laravel migrations |

Core rule: **the phone observes, the server decides.** The client sends raw records only;
every outcome that counts (BUY / REFER / BLOCKED / NO_CORRECTION_NEEDED, commission,
flags) is computed on the server.

## 1. Tickets: one sub-issue, one branch, one PR

Work is tracked as GitHub issues. Each **epic** (parent issue) has **sub-issues**; you
always work on a single sub-issue (or a small standalone issue). Labels tell you where it
belongs:

- Area: `server` (Laravel, `server/`) or `ui` (Next.js, `apps/` and `packages/`)
- Phase: `phase-1` … `phase-5`. `phase-1` is only the minimal setup needed to test.

**Stay inside the ticket's scope.**
- A `server` ticket changes only `server/` (and docs). Do not touch `apps/` or `packages/`.
- A `ui` ticket changes only `apps/` and `packages/` (and docs). Do not touch `server/`. Use mock data
  until the server endpoint exists; follow the contract in `docs/api.md`.
- Do only what the ticket's Tasks list. Anything else you find (bugs, refactors, missing
  endpoints) gets a new issue, not extra changes in this PR.

**Check dependencies before you start.** Every ticket has a "Depends on" section (also
linked as a GitHub issue dependency):
- **Depends on**: these tickets must be closed first. Do not start until they are.
- **Uses API from** (UI tickets): not required to start. Build with mock data that follows
  the Swagger contract, and switch to the real endpoint once it is merged.
- If you discover a new dependency, add it to the ticket's "Depends on" section (and the
  GitHub dependency link) before you continue.

Tickets owned by someone without GitHub access yet are recorded in `tickets/<issue-number>.md`.

Never commit to `main`.

```
<type>/<issue-number>-<short-name>

feat/12-screening-ladder
fix/31-sync-duplicate
docs/7-api-reference
chore/4-ci-setup
```

- `type` is one of `feat`, `fix`, `docs`, `chore`, `refactor`, `test`.
- `short-name` is lowercase, hyphenated, 2–4 words.
- Branch from an up-to-date `main`: `git switch main && git pull && git switch -c feat/12-screening-ladder`.
- If there is no issue number for the task, ask for one before creating the branch.
- Commit messages: imperative and short, ending with the issue, e.g. `Add ladder step logic (#12)`.
- **Never add co-author or attribution lines** to commits or PRs: no `Co-Authored-By:`,
  no `Claude-Session:`, no "Generated with …" footers. The commit author is the team
  member who made the change.
- One sub-issue per branch, one branch per PR.

### Every PR closes an issue and is documented

- The PR body says `Closes #<sub-issue-number>`. A PR that closes no issue is not merged.
- Fill in the PR template completely: what changed, why, the requirement IDs, how to test
  it (exact steps), screenshots for UI, and any open question (Q-xx) it touches.
- Update the docs other people rely on, in the same PR: every endpoint must appear
  correctly in the Swagger UI (`/docs/api`, generated from code — use Form Requests and
  API Resources, plus a PHPDoc summary on the controller method), `docs/client.md` for
  shared UI modules, README for setup changes.
- CI must be green and one reviewer from outside your area must approve.

## 2. Write minimal, clean code

- Do exactly what the ticket asks. No speculative features, no unrelated refactors.
- Prefer the simplest thing that works; delete before you add.
- Small functions with one job. Descriptive names over abbreviations (`lensPower`, not `lp`).
- No dead code, commented-out code or leftover `console.log` / `dd()`.
- Reuse existing helpers before writing new ones. Search first.
- No new dependency without a clear reason stated in the PR.
- Keep every number the screening uses in the protocol version, never hard-coded.

## 3. Comments: clear and purposeful

- Explain **why**, not what. The code already says what.
- Every non-obvious rule gets a comment with its requirement ID:
  ```js
  // S-62: orientation must come from a CSPRNG, never Math.random
  ```
- Public functions/classes get a short doc block (TSDoc in `apps/` and `packages/`, PHPDoc in `server/`):
  purpose, params, return value.
- Formulas get the formula and units:
  ```js
  // S-53: height (mm) = 2 × distance (mm) × tan(angle / 2), angle = 5′ × 10^logMAR
  ```
- No noise comments (`// increment i`), no TODOs without an issue number (`// TODO(#45): ...`).

## 4. Best practices

**Security (X-08 to X-16)**
- Validate all input on the server (Laravel Form Requests). Never trust the client.
- Check role/ownership on every API request; a distributor never sees another's data.
- Eloquent / query builder only (prepared statements); no raw string-built SQL.
- Secrets live in `.env` / `.env.local` only. Never commit them. The Supabase
  **service role key never goes in `apps/` or `packages/`** — only the anon key, via `NEXT_PUBLIC_` vars.

**Server (Laravel)**
- Thin controllers; business logic in service classes (e.g. `app/Screening/Scorer.php`).
- Every schema change is a migration. Never edit tables in the Supabase dashboard.
- Screenings and symbol records are append-only (S-107). Sync endpoints are idempotent (X-06).
- Write a feature test for every endpoint and a unit test for every scoring rule.
  Tests run on in-memory SQLite; they never touch Supabase.

**Client (Next.js)**
- TypeScript everywhere, `strict` on. No `any` without a comment saying why.
- App Router: pages in `src/app`, shared UI in `src/components`, logic in `src/lib`.
  Server Components by default; add `"use client"` only where a component needs the
  browser (the screening flow, offline queue, device APIs).
- Style with Tailwind utility classes and the shared design tokens; no one-off CSS files.
- Handle loading, empty, error and offline states for every screen the user can hit.
- Must work offline (D-36 to D-39): queue writes in IndexedDB, sync when online.
- Target Chrome for Android 100+ (X-17); keep first load small (X-18).

**Before you finish**
- `npm run lint && npm run typecheck && npm test && npm run build` passes (repo root, every client workspace).
- `cd server && php artisan test` passes.
- You ran the change and saw it work, not only the tests.

## 5. Use the right skills — especially for UI

This repo ships project skills in `.claude/skills/` (installed with `npx skills`, pinned in
`skills-lock.json`). Load the relevant one **before** starting the work:

| Task | Project skill |
| --- | --- |
| Any UI screen or component | `frontend-design` (layout, hierarchy, a distinctive non-generic look), then check it against `web-design-guidelines` |
| Animation in React / Next.js | `gsap-react` (useGSAP, refs, cleanup) with `gsap-core`; `gsap-timeline` for sequences; `gsap-scrolltrigger`, `gsap-plugins`, `gsap-utils` when needed; `gsap-performance` before merging |
| Deciding whether and how something should move | `find-animation-opportunities`, `animation-vocabulary` |
| Reviewing or fixing motion | `review-animations`, `improve-animations`; `remove-animations` when the UI feels slow or over-animated |

Other skills, if your agent has them:

| Task | Use |
| --- | --- |
| Accessibility | `design:accessibility-review`: WCAG 2.1 AA, contrast, touch targets, screen readers |
| Button labels, errors, empty states | `design:ux-copy` |
| Reviewing your own diff | `code-review`, `simplify` |
| Auth, input handling, secrets | `security-review` |

Motion rules: animation must help the user understand what happened. Never animate the
screening test area or a symbol (S-14, S-51), respect `prefers-reduced-motion`, and keep the
distributor app fast on low-end Android phones (X-18).

**UI rules for this product**
- Mobile first: design for a ~360px Android screen, then scale up (admin works 360–1920px, X-19).
- Big, clear touch targets (min 48px; answer arrows at least 64×64, S-45).
- Users may be older and have low literacy: short words, icons with labels, one task per screen.
- Always say "near vision screening", never "eye test". Never show a diagnosis (S-75).
- The screening test area is plain white with nothing else in it and no CSS scaling (S-14, S-57).
- Every screen has a loading, empty, error and offline state.
- Never use the browser's `alert()`, `confirm()` or `prompt()`, and no inline alert text
  near the bottom buttons. Show messages that need attention with the `TopModal` component
  (`packages/ui/src/TopModal.tsx`): it appears at the top of the screen, because the
  action buttons live at the bottom.
- Use semantic HTML (`button`, `label`, `main`, headings in order) before adding ARIA.

## 6. When unsure

Ask instead of guessing. Open questions in the requirements doc (Q-xx) are not decided:
don't invent an answer to one in code. Flag it in the PR instead.
