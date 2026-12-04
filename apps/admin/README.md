# Admin app (`@readerops/admin`)

The desktop dashboard for Eyecon admins (#161), deployed on its own domain (`admin.<domain>`):
a normal website (no PWA, no service worker), online only, email + password sign-in
(`/sign-in`), and every page behind the admin guard (#86) in the admin frame (#87).

```bash
cp .env.example .env.local     # API, Supabase, and NEXT_PUBLIC_DISTRIBUTOR_APP_URL
npm run dev:admin              # from the repo root → http://localhost:3001
```

Shared code comes from `@readerops/ui` and `@readerops/core`. Everything else:
[`docs/client.md`](../../docs/client.md).
