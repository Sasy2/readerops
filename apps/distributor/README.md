# Distributor app (`@readerops/distributor`)

The phone PWA for distributors (#161), deployed on its own domain (`app.<domain>`): installable,
works offline, near vision screening (`/test`), phone + PIN sign-in (`/sign-in`), and every page
behind the distributor guard (#89).

```bash
cp .env.example .env.local     # API, Supabase, and NEXT_PUBLIC_ADMIN_APP_URL
npm run dev:distributor        # from the repo root → http://localhost:3000
```

Shared code comes from `@readerops/ui` and `@readerops/core`. Everything else:
[`docs/client.md`](../../docs/client.md).
