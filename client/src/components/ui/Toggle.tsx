/** iOS-style switch (HIG toggles.md) in the clinical accent. The off track uses border-strong (3.92:1) so it stays visible. The whole row is the tap target. */
export function Toggle({
  label,
  checked,
  onChange,
}: {
  label: string;
  checked: boolean;
  onChange: (checked: boolean) => void;
}) {
  return (
    <label className="flex min-h-11 cursor-pointer items-center justify-between gap-4 px-4 py-2.5">
      <span>{label}</span>
      <input
        type="checkbox"
        role="switch"
        checked={checked}
        onChange={(e) => onChange(e.target.checked)}
        className="peer sr-only"
      />
      <span
        aria-hidden
        className="relative h-[31px] w-[51px] shrink-0 rounded-pill bg-border-strong transition-colors peer-checked:bg-accent peer-focus-visible:outline-3 peer-focus-visible:outline-focus after:absolute after:top-[2px] after:left-[2px] after:size-[27px] after:rounded-pill after:bg-surface after:shadow-elevated after:transition-transform peer-checked:after:translate-x-5"
      />
    </label>
  );
}
