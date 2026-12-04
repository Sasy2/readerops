/**
 * iOS segmented control (HIG segmented-controls.md): one choice from a few equal-width options.
 * The chosen one is filled with the accent, so it reads as on at a glance.
 */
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
      className="grid auto-cols-fr grid-flow-col gap-0.5 rounded-card bg-accent-tint/70 p-1"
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
            className={`min-h-10 rounded-control px-3 text-label font-semibold transition-colors duration-200 ${selected ? "bg-accent text-surface" : "text-accent hover:bg-surface/70"}`}
          >
            {option.label}
          </button>
        );
      })}
    </div>
  );
}
