import type { ReactNode } from "react";
import { AlertIcon, InboxIcon, OfflineIcon, SpinnerIcon } from "./icons";

/**
 * The shared layout for loading, empty, error and offline screens (AGENTS.md: every screen
 * has all four). One icon, a short title, one sentence and at most one action, so the
 * screen stays clear for users with low literacy.
 */
function StateMessage({
  icon,
  iconClassName,
  title,
  message,
  action,
  role,
}: {
  icon: ReactNode;
  iconClassName: string;
  title: string;
  message?: string;
  action?: ReactNode;
  role?: "status" | "alert";
}) {
  return (
    <div
      role={role}
      className="mx-auto flex w-full max-w-reading flex-col items-center gap-3 px-gutter py-section text-center"
    >
      <div
        aria-hidden="true"
        className={`flex size-16 items-center justify-center rounded-pill ${iconClassName}`}
      >
        {icon}
      </div>
      <h2 className="text-heading font-semibold text-ink">{title}</h2>
      {message && <p className="text-body text-ink-muted">{message}</p>}
      {action && <div className="mt-2 w-full max-w-xs">{action}</div>}
    </div>
  );
}

type StateProps = { title?: string; message?: string; action?: ReactNode };

/** Shown while data loads. Announced politely to screen readers. */
export function LoadingState({
  title = "Loading…",
  message,
}: Omit<StateProps, "action">) {
  return (
    <StateMessage
      role="status"
      icon={<SpinnerIcon className="size-8" />}
      iconClassName="bg-accent-tint text-accent"
      title={title}
      message={message}
    />
  );
}

/** Shown when a list has nothing in it yet. Pass the action that adds the first item. */
export function EmptyState({
  title = "Nothing here yet",
  message,
  action,
}: StateProps) {
  return (
    <StateMessage
      icon={<InboxIcon className="size-8" />}
      iconClassName="bg-surface-subtle text-ink-muted"
      title={title}
      message={message}
      action={action}
    />
  );
}

/** Shown when loading or saving failed. Pass a "Try again" button as the action. */
export function ErrorState({
  title = "Something went wrong",
  message = "Please try again.",
  action,
}: StateProps) {
  return (
    <StateMessage
      role="alert"
      icon={<AlertIcon className="size-8" />}
      iconClassName="bg-danger-tint text-danger"
      title={title}
      message={message}
      action={action}
    />
  );
}

/**
 * Shown when a screen needs the network and there is none (D-36 to D-39). Screens that work
 * offline should keep working instead and rely on the offline banner (#64).
 */
export function OfflineState({
  title = "You are offline",
  message = "This page needs the internet. Connect, then try again.",
  action,
}: StateProps) {
  return (
    <StateMessage
      role="status"
      icon={<OfflineIcon className="size-8" />}
      iconClassName="bg-warning-tint text-warning"
      title={title}
      message={message}
      action={action}
    />
  );
}
