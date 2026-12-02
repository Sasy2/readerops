export type Stat = {
  value: string;
  label: string;
  /** Optional qualifier under the label ("GH₵ 60 verified"). */
  note?: string;
  /** Spans the whole row, for values too long for a narrow tile (money). */
  wide?: boolean;
};

/**
 * A row of totals ("18 screenings"). The figure is the content, so it is large and uses
 * tabular numbers; the label underneath says what it counts.
 */
export function StatTiles({
  stats,
  className = "",
}: {
  stats: Stat[];
  /** Grid columns, e.g. "grid-cols-3" or "grid-cols-2 md:grid-cols-4". */
  className?: string;
}) {
  return (
    <dl className={`grid gap-2 ${className}`}>
      {stats.map((stat) => (
        <div
          key={stat.label}
          className={`flex flex-col gap-0.5 rounded-card border border-border bg-surface px-3 py-3 ${stat.wide ? "col-span-full" : ""}`}
        >
          <dt className="order-2 text-label text-ink-muted">{stat.label}</dt>
          <dd className="order-1 text-title font-semibold tabular-nums">
            {stat.value}
          </dd>
          {stat.note && (
            <dd className="order-3 text-caption text-ink-subtle">
              {stat.note}
            </dd>
          )}
        </div>
      ))}
    </dl>
  );
}

/** Says plainly that the numbers above are samples until the server is connected. */
export function SampleDataNote() {
  return (
    <p className="text-caption text-ink-subtle">
      Sample numbers. Real figures appear once the server is connected.
    </p>
  );
}
