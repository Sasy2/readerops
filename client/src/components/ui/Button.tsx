"use client";

// Client component: the loading guard wraps onClick, and event handlers only run in the browser.
import type { ButtonHTMLAttributes, MouseEvent, ReactNode, Ref } from "react";
import { buttonClassName, type ButtonVariant } from "./buttonStyles";
import { SpinnerIcon } from "./icons";

export type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
  /** See buttonStyles.ts. Names match the screening flow (#67). */
  variant?: ButtonVariant;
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
      className={buttonClassName(variant, className)}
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
