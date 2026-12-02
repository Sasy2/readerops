/**
 * "Step 2 of 5" with a progress bar. Text rather than numbered dots: it stays readable at 360px
 * and does not rely on counting small marks. The text carries the meaning; the bar is decorative.
 */
export function StepIndicator({
  current,
  total,
  label,
}: {
  /** 1-based number of the step on screen. */
  current: number;
  total: number;
  /** Optional name of the step, e.g. "Health questions". */
  label?: string;
}) {
  const percent = Math.round((Math.min(current, total) / total) * 100);

  return (
    <div className="flex flex-col gap-2">
      <p className="text-label text-ink-muted">
        <span className="font-semibold text-ink">
          Step {current} of {total}
        </span>
        {label && <span>: {label}</span>}
      </p>
      <div
        aria-hidden="true"
        className="h-2 w-full overflow-hidden rounded-pill bg-surface-subtle"
      >
        <div
          className="h-full rounded-pill bg-accent"
          style={{ width: `${percent}%` }}
        />
      </div>
    </div>
  );
}
