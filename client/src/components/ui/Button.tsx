import type { ButtonHTMLAttributes, Ref } from "react";

/**
 * Capsule buttons (HIG buttons.md) on the clinical design tokens (#62).
 * primary – filled accent: the one most likely action per screen
 * tinted  – accent text on the accent tint: the other actions
 * inverse – white fill on the accent handover screens, where an accent button would disappear
 */
type Variant = "primary" | "tinted" | "inverse";

const VARIANTS: Record<Variant, string> = {
  primary: "bg-accent text-surface hover:bg-accent-hover active:bg-accent-pressed disabled:bg-surface-subtle disabled:text-ink-subtle",
  tinted: "bg-accent-tint text-accent active:bg-surface-hover disabled:bg-surface-subtle disabled:text-ink-subtle",
  inverse: "bg-surface text-accent active:bg-accent-tint",
};

/** Full-width, at least 48px tall (`min-h-touch`, above the 44pt minimum hit region). */
export function Button({
  variant = "primary",
  className = "",
  ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: Variant; ref?: Ref<HTMLButtonElement> }) {
  return (
    <button
      type="button"
      className={`min-h-touch w-full rounded-pill px-5 text-body font-semibold transition-colors disabled:cursor-not-allowed ${VARIANTS[variant]} ${className}`}
      {...props}
    />
  );
}
