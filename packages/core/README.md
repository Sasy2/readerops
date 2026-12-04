# `@readerops/core`

Shared client logic with no UI, used by both apps (#161): the API client and env config (#65),
the Supabase auth module (#81), phone numbers, safe redirects after sign-in, connectivity and
role checks. Screening logic is not here: it belongs to the distributor app
(`apps/distributor/src/screening`).

- Import by name from an app: `import { signInDistributor } from "@readerops/core/auth"`.
- Ships TypeScript source; each app compiles it (`transpilePackages` in `next.config.ts`).
- Never imports from an app. Code only one app needs stays in that app.
- Tests: `npm test -w @readerops/core`.

How each module is used: [`docs/client.md`](../../docs/client.md) (Calling the API, Auth, Route guards).
