# `@readerops/ui`

The shared design system for both apps (#161): the design tokens (`src/tokens.css`, #62) and
every shared component (#63): `Button`, `ButtonLink`, `Input`, `Select`, `Field`, `Card`,
`Group`, `Toggle`, `SegmentedControl`, `TopModal`, `Toast`, `StateMessage`, `StepIndicator`,
`AppHeader`, `BrandMark`, `OfflineBanner`, `ServerStatus`, `AttentionList`, `StatTiles`, icons.

- Import by name: `import { Button } from "@readerops/ui/Button"`.
- Each app's `globals.css` imports Tailwind, then `src/tokens.css`, and tells Tailwind to scan
  this package (`@source`), so classes used here are generated in both apps.
- Change a token or component here and both apps change: check both (`npm run build`).
- Never imports from an app. Shared logic comes from `@readerops/core`.

Tokens, components and the demo page (admin app `/dev/components`): [`docs/client.md`](../../docs/client.md).
