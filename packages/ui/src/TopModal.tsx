"use client";

import { useEffect, useId, useRef, type ReactNode } from "react";
import { Button } from "./Button";
import type { ButtonVariant } from "./buttonStyles";

/**
 * The app's only way to show a message that needs attention. Never use the browser's
 * alert(), confirm() or prompt(): they block the page and look foreign (AGENTS.md).
 *
 * It drops in at the top of the screen, because the action buttons live at the bottom.
 * Closes with its button, the Escape key, or a tap on the dimmed background.
 *
 * As a confirmation: pass `onAction`, and the modal shows the action plus a Cancel button
 * (`onClose`). Focus starts on Cancel, so a stray Enter never confirms a hard-to-undo action.
 * `children` sit between the message and the buttons, e.g. a field the action needs.
 */
export function TopModal({
  title,
  message,
  actionLabel = "OK",
  onClose,
  onAction,
  actionVariant = "primary",
  cancelLabel = "Cancel",
  loading = false,
  children,
}: {
  title: string;
  message: string;
  actionLabel?: string;
  onClose: () => void;
  /** Makes this a confirmation: the action button calls this instead of `onClose`. */
  onAction?: () => void;
  /** `danger` for actions that are hard to undo. */
  actionVariant?: ButtonVariant;
  cancelLabel?: string;
  /** While the action runs: the action shows a spinner, and closing is ignored. */
  loading?: boolean;
  children?: ReactNode;
}) {
  const titleId = useId();
  const messageId = useId();
  const action = useRef<HTMLButtonElement>(null);
  const cancel = useRef<HTMLButtonElement>(null);
  const isConfirmation = Boolean(onAction);

  // Move focus into the modal once, when it opens.
  useEffect(() => {
    (isConfirmation ? cancel : action).current?.focus();
  }, [isConfirmation]);

  // Escape closes it, unless the action is still running.
  useEffect(() => {
    const onKey = (e: KeyboardEvent) =>
      e.key === "Escape" && !loading && onClose();
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [onClose, loading]);

  return (
    <div
      className="fixed inset-0 z-50 flex flex-col items-center bg-ink/30 px-3 pt-[calc(env(safe-area-inset-top)+12px)]"
      onClick={() => !loading && onClose()}
    >
      <div
        role={isConfirmation ? "alertdialog" : "dialog"}
        aria-modal="true"
        aria-labelledby={titleId}
        aria-describedby={messageId}
        onClick={(e) => e.stopPropagation()}
        className="top-modal flex w-full max-w-lg flex-col gap-3 rounded-sheet bg-surface p-5 text-ink shadow-elevated"
      >
        <h2 id={titleId} className="text-heading font-semibold">
          {title}
        </h2>
        <p id={messageId} className="text-label text-ink-muted">
          {message}
        </p>
        {children}
        {isConfirmation ? (
          <div className="mt-1 flex flex-col-reverse gap-3 sm:flex-row">
            <Button
              ref={cancel}
              variant="tinted"
              onClick={() => !loading && onClose()}
            >
              {cancelLabel}
            </Button>
            <Button
              ref={action}
              variant={actionVariant}
              loading={loading}
              onClick={onAction}
            >
              {actionLabel}
            </Button>
          </div>
        ) : (
          <Button ref={action} variant={actionVariant} onClick={onClose}>
            {actionLabel}
          </Button>
        )}
      </div>
    </div>
  );
}
