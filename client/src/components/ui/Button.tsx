"use client";

// Client component: the loading guard wraps onClick, and event handlers only run in the browser.
import type { ButtonHTMLAttributes, MouseEvent, ReactNode, Ref } from "react";
import { SpinnerIcon } from "./icons";

/**
 * Button variants. Prop names match the screening flow (#67) so it can switch to this file unchanged.
 * primary – filled accent: the one main action on a screen (use only one per screen)
 * tinted  – accent text on the accent tint: every other action
 * inverse – white fill, for buttons on an accent background where an accent button would disappear
 * danger  – destructive actions that are hard to undo (deactivate, write off); confirm first
 */
type Variant = "primary" | "tinted" | "inverse" | "danger";

const VARIANTS: Record<Variant, string> = {
  primary:
    "bg-accent text-surface hover:bg-accent-hover active:bg-accent-pressed",
  tinted:
    "bg-accent-tint text-accent hover:bg-surface-hover active:bg-surface-hover",
  inverse: "bg-surface text-accent hover:bg-accent-tint active:bg-accent-tint",
  danger: "bg-danger text-surface hover:bg-danger/90 active:bg-danger/80",
};

export type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: Variant;
  /** Decorative icon shown before the label. The label must still say what the button does. */
  icon?: ReactNode;
  /** Shows a spinner and ignores taps, so a slow save is not sent twice. */
  loading?: boolean;
  ref?: Ref<HTMLButtonElement>;
};

/**
 * Full-width, pill-shaped button at least 48px tall (`min-h-touch`, AGENTS.md touch-target rule).
 *
 * There is deliberately no greyed-out disabled style: disabled buttons fail contrast and do not
 * say what is missing (NHS and GOV.UK design systems). Let the tap happen and explain instead.
 * While `loading`, the button keeps its colour and uses `aria-disabled` so it stays focusable.
 */
export function Button({
  variant = "primary",
  icon,
  loading = false,
  className = "",
  children,
  onClick,
  ...props
}: ButtonProps) {
  function handleClick(event: MouseEvent<HTMLButtonElement>) {
    if (loading) {
      event.preventDefault();
      return;
    }
    onClick?.(event);
  }

  return (
    <button
      type="button"
      aria-disabled={loading || undefined}
      aria-busy={loading || undefined}
      onClick={handleClick}
      className={`inline-flex min-h-touch w-full items-center justify-center gap-2 rounded-pill px-5 py-2 text-body font-semibold transition-colors aria-busy:cursor-progress ${VARIANTS[variant]} ${className}`}
      {...props}
    >
      {loading ? (
        <SpinnerIcon className="size-5 shrink-0" />
      ) : (
        icon && (
          <span
            aria-hidden="true"
            className="flex size-5 shrink-0 items-center"
          >
            {icon}
          </span>
        )
      )}
      {children}
    </button>
  );
}
