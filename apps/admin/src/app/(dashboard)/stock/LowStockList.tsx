import { AlertIcon, CheckIcon } from "@readerops/ui/icons";
import { formatLensPower } from "@readerops/core/lensPower";
import { formatPairs, type LowStock } from "@/lib/stock";

/**
 * A-25: one row per distributor and lens power below its alert level, fewest pairs first (the
 * server's order). When nobody is low it says so, rather than showing an empty box.
 */
export function LowStockList({ rows }: { rows: LowStock[] }) {
  if (rows.length === 0) {
    return (
      <p className="flex min-h-touch items-center gap-3 rounded-card border border-border bg-surface px-4 py-3">
        <CheckIcon
          aria-hidden="true"
          className="size-5 shrink-0 text-success"
        />
        No distributor is below an alert level.
      </p>
    );
  }

  return (
    <ul className="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
      {rows.map((row) => (
        <li
          key={`${row.distributor.id}-${row.lens_power}`}
          className="flex min-h-touch items-center gap-3 rounded-card border border-border bg-surface px-4 py-3"
        >
          <span
            aria-hidden="true"
            className="flex size-10 shrink-0 items-center justify-center rounded-pill bg-warning-tint text-warning"
          >
            <AlertIcon className="size-5" />
          </span>
          <div className="flex min-w-0 flex-col">
            <p className="truncate font-semibold">
              {row.distributor.full_name}
            </p>
            <p className="text-label text-ink-muted">
              {formatLensPower(row.lens_power)}: {formatPairs(row.quantity)}{" "}
              left (alert below {row.low_stock_threshold})
            </p>
          </div>
        </li>
      ))}
    </ul>
  );
}
