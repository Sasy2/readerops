/** iOS segmented control (HIG segmented-controls.md): one choice from a few equal-width options. */
export function SegmentedControl<T extends string>({
  label,
  options,
  value,
  onChange,
}: {
  label: string;
  options: { value: T; label: string }[];
  value: T;
  onChange: (value: T) => void;
}) {
  return (
    <div
      role="radiogroup"
      aria-label={label}
      className="grid auto-cols-fr grid-flow-col gap-0.5 rounded-control bg-surface-subtle p-0.5"
    >
      {options.map((option) => {
        const selected = option.value === value;
        return (
          <button
            key={option.value}
            type="button"
            role="radio"
            aria-checked={selected}
            onClick={() => onChange(option.value)}
            className={`min-h-9 rounded-[8px] text-label font-semibold transition-colors ${selected ? "bg-surface shadow-card" : "text-ink"}`}
          >
            {option.label}
          </button>
        );
      })}
    </div>
  );
}
