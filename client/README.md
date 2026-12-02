# ReaderOps Client

Next.js 16 (TypeScript, App Router, Tailwind CSS v4) web application for the **ReaderOps** distributor PWA and admin dashboard.

> ReaderOps identifies people who may benefit from ready-made reading glasses, and refers everyone else to an eye care professional. It does not diagnose eye conditions.

## Getting Started

Requirements: Node.js 24+.

```bash
npm ci
cp .env.example .env.local
# Fill in NEXT_PUBLIC_* variables from the project settings
npm run dev
```

Format, then verify lint, formatting and production build before pushing (CI runs the same checks):

```bash
npm run format
npm run lint
npm run format:check
npm run build
```

Prettier owns formatting (double quotes, semicolons) and sorts Tailwind classes in a fixed
order. ESLint uses `eslint-config-prettier`, so it never reports formatting issues.

## Design Tokens (`src/app/globals.css`)

All design tokens are defined with Tailwind v4 `@theme` in [`src/app/globals.css`](src/app/globals.css) and loaded with `IBM Plex Sans` + `IBM Plex Mono` in [`src/app/layout.tsx`](src/app/layout.tsx). The palette is daylight-first for outdoor phone readability (`360px` to `1920px`, `X-19`) and reserves pure `#ffffff` / `#000000` for the near-vision screening area (`S-14`).

### Colours

| Token / Utility                    | Hex                   | Role                                            | WCAG contrast                                 |
| ---------------------------------- | --------------------- | ----------------------------------------------- | --------------------------------------------- |
| `bg-canvas`                        | `#f6f8fa`             | App shell and page backdrop                     | —                                             |
| `bg-surface`                       | `#ffffff`             | Cards, panels, and screening test area (`S-14`) | —                                             |
| `bg-surface-subtle`                | `#eef2f6`             | Recessed inputs, table headers, subtle fills    | —                                             |
| `bg-surface-hover`                 | `#e3e9f0`             | Hover state for subtle surfaces                 | —                                             |
| `text-ink`                         | `#0f172a`             | Primary headings and body copy                  | `17.85:1` on `surface`, `16.77:1` on `canvas` |
| `text-ink-muted`                   | `#475569`             | Secondary labels and supporting copy            | `7.58:1` on `surface`, `7.12:1` on `canvas`   |
| `text-ink-subtle`                  | `#526071`             | Placeholders, captions, metadata                | `6.42:1` on `surface`, `6.03:1` on `canvas`   |
| `bg-accent` / `text-accent`        | `#0b636b`             | Primary action, active nav, focus ring          | `6.97:1` white on `accent`                    |
| `bg-accent-hover`                  | `#09555c`             | Primary button hover                            | —                                             |
| `bg-accent-pressed`                | `#084e54`             | Primary button active/pressed                   | `9.43:1` white on pressed                     |
| `bg-accent-tint`                   | `#e6f3f4`             | Tinted selection / active pill background       | `6.14:1` `accent` on `accent-tint`            |
| `border-border`                    | `#d5dde6`             | Card dividers and table hairlines               | —                                             |
| `border-border-strong`             | `#738296`             | Interactive input and control borders           | `3.92:1` on `surface` (WCAG 1.4.11)           |
| `text-success` / `bg-success-tint` | `#146c3b` / `#e7f5ed` | `BUY` / verified / synced status                | `6.49:1` on `surface`, `5.77:1` on tint       |
| `text-warning` / `bg-warning-tint` | `#9a4300` / `#fff3e6` | `REFER` / low stock / quality flag              | `6.61:1` on `surface`, `6.05:1` on tint       |
| `text-danger` / `bg-danger-tint`   | `#b91c1c` / `#feecec` | `BLOCKED` / destructive / error state           | `6.47:1` on `surface`, `5.68:1` on tint       |
| `text-info` / `bg-info-tint`       | `#0b5394` / `#e8f1fa` | Protocol / informational notice                 | `7.84:1` on `surface`, `6.87:1` on tint       |

> Do not use status colours (`success`, `warning`, `danger`, `info`) for decorative accents.

### Type Scale & Fonts

- `font-sans`: `IBM Plex Sans` with system UI fallbacks
- `font-mono`: `IBM Plex Mono` (use `tabular-nums` for logMAR, dioptre powers, currency, and counts)
- `text-display` (`32px` / `1.18`), `text-title` (`24px` / `1.25`), `text-heading` (`19px` / `1.35`), `text-body` (`16px` / `1.5`), `text-label` (`14px` / `1.4`), `text-caption` (`13px` / `1.38`)

### Touch Targets, Spacing, Radius & Shadows

- **Touch targets:** Use `touch-target` (`min-w-touch min-h-touch`, `48px × 48px`) on every interactive control, and `touch-target-lg` (`64px × 64px`) on screening answer buttons (`S-45`).
- **Spacing & containers:** `p-gutter` (`16px`), `gap-section` (`24px`), `max-w-reading` (`42rem`), `max-w-shell` (`80rem`).
- **Radius:** `rounded-control` (`10px`), `rounded-card` (`14px`), `rounded-sheet` (`20px`), `rounded-pill` (`9999px`).
- **Shadows:** `shadow-card`, `shadow-elevated`, `shadow-focus`.
- **Accessibility defaults:** `3px` `:focus-visible` outline (`--color-focus`), `touch-action: manipulation` on interactive controls, `.skip-link` helper, and `prefers-reduced-motion` safeguards.
