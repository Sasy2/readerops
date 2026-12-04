/**
 * Button variants, shared by `Button` and `ButtonLink`. Kept out of Button.tsx because that file
 * is a Client Component, and Server Components cannot call functions exported from one.
 * primary – filled accent: the one main action on a screen (use only one per screen)
 * tinted  – accent text on the accent tint: every other action
 * inverse – white fill, for buttons on an accent background where an accent button would disappear
 * danger  – destructive actions that are hard to undo (deactivate, write off); confirm first
 */
export type ButtonVariant = "primary" | "tinted" | "inverse" | "danger";

const VARIANTS: Record<ButtonVariant, string> = {
  primary:
    "bg-accent text-surface hover:bg-accent-hover active:bg-accent-pressed",
  tinted:
    "bg-accent-tint text-accent hover:bg-surface-hover active:bg-surface-hover",
  inverse: "bg-surface text-accent hover:bg-accent-tint active:bg-accent-tint",
  danger: "bg-danger text-surface hover:bg-danger/90 active:bg-danger/80",
};

/**
 * Full-width button at least 48px tall (`min-h-touch`, AGENTS.md touch-target rule). Its corner
 * is `--radius-button`: softly squared in the admin, a pill in the distributor app.
 */
export function buttonClassName(variant: ButtonVariant, className = "") {
  return `inline-flex min-h-touch w-full items-center justify-center gap-2 rounded-[var(--radius-button)] px-5 py-2 text-body font-semibold transition-colors aria-busy:cursor-progress ${VARIANTS[variant]} ${className}`;
}
