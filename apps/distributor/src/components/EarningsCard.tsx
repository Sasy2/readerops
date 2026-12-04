import Link from "next/link";
import { ChevronRightIcon } from "@readerops/ui/icons";
import { formatCedis } from "@readerops/core/sampleData";

/**
 * This month's earnings on the home (#119): verified commission, which counts for pay, and what
 * is still waiting for the server to check the sale against a scored screening. The bar shows
 * the split at a glance; the words under it say the same thing, so the bar is decoration for
 * screen readers. Opens /earnings.
 */
export function EarningsCard({
  earnedCedis,
  verifiedCedis,
}: {
  earnedCedis: number;
  verifiedCedis: number;
}) {
  const waitingCedis = Math.max(earnedCedis - verifiedCedis, 0);
  const verifiedShare =
    earnedCedis > 0 ? Math.round((verifiedCedis / earnedCedis) * 100) : 0;

  return (
    <Link
      href="/earnings"
      className="flex flex-col gap-3 rounded-card border border-border bg-surface px-4 py-4 transition-colors hover:bg-surface-hover active:bg-surface-hover"
    >
      <span className="flex items-center justify-between gap-3">
        <span className="flex flex-col">
          <span className="text-title font-semibold tabular-nums">
            {formatCedis(earnedCedis)}
          </span>
          <span className="text-label text-ink-muted">Earned</span>
        </span>
        <ChevronRightIcon className="size-5 shrink-0 text-ink-subtle" />
      </span>
      <span
        aria-hidden="true"
        className="flex h-2.5 overflow-hidden rounded-pill bg-warning-tint"
      >
        <span className="bg-success" style={{ width: `${verifiedShare}%` }} />
      </span>
      <span className="grid grid-cols-2 gap-3 text-label">
        <span className="flex flex-col">
          <span className="font-semibold text-success tabular-nums">
            {formatCedis(verifiedCedis)} verified
          </span>
          <span className="text-ink-muted">Counts for your pay</span>
        </span>
        <span className="flex flex-col">
          <span className="font-semibold text-warning tabular-nums">
            {formatCedis(waitingCedis)} waiting
          </span>
          <span className="text-ink-muted">Checked once sales are sent</span>
        </span>
      </span>
    </Link>
  );
}
