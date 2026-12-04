import type { ReactNode } from "react";

/** Ids that tie a control to its hint and error, so screen readers read them with the label. */
export type FieldIds = { control: string; hint: string; error: string };

/** Space-separated ids for `aria-describedby`, or undefined when there is nothing to describe. */
export function describedBy(ids: FieldIds, hint?: string, error?: string) {
  const parts = [hint && ids.hint, error && ids.error].filter(Boolean);
  return parts.length ? parts.join(" ") : undefined;
}

/**
 * Label, hint and error laid out around one form control. The label is always visible
 * (placeholders vanish while typing and are hard to read for users with blurry near vision).
 */
export function Field({
  ids,
  label,
  hint,
  error,
  children,
}: {
  ids: FieldIds;
  label: string;
  hint?: string;
  error?: string;
  children: ReactNode;
}) {
  return (
    <div className="flex flex-col gap-1.5">
      <label
        htmlFor={ids.control}
        className="text-label font-semibold text-ink"
      >
        {label}
      </label>
      {hint && (
        <p id={ids.hint} className="text-label text-ink-muted">
          {hint}
        </p>
      )}
      {error && (
        <p id={ids.error} className="text-label font-semibold text-danger">
          {error}
        </p>
      )}
      {children}
    </div>
  );
}

/**
 * Shared look for text inputs and selects; the border turns red when there is an error. Each app
 * sets the corner and resting border (`--radius-field`, `--field-border`): the distributor app
 * uses plain white rounded fields, as in its phone references.
 */
export function controlClassName(hasError: boolean) {
  return `min-h-touch w-full rounded-[var(--radius-field)] border-2 bg-surface px-4 text-body text-ink ${
    hasError ? "border-danger" : "border-[var(--field-border)]"
  }`;
}
