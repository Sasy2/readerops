import Link from "next/link";
import type { ReactNode } from "react";
import { CheckIcon, ChevronRightIcon } from "@/components/ui/icons";

export type AttentionItem = {
  icon: ReactNode;
  /** The number to act on, shown large. Items with a count of 0 are left out. */
  count: number;
  /** What the number means in a few plain words, for one and for more ("record", "records"). */
  label: { one: string; other: string };
  /** Optional detail on a second line ("+2.00: 1 left"). */
  detail?: string;
  /** warning for things that block work (low stock, flags); neutral otherwise. */
  tone?: "warning" | "neutral";
  /** The page where this can be dealt with. The whole row becomes the link. */
  href?: string;
};

const TONES = {
  warning: "bg-warning-tint text-warning",
  neutral: "bg-accent-tint text-accent",
};

const ROW =
  "flex min-h-touch items-center gap-3 rounded-card border border-border bg-surface px-4 py-3";

/**
 * "What needs attention" for a home screen: one row per item, a big number, an icon and a
 * short label, so it can be read at a glance by someone who reads slowly. Only items that need
 * action are shown; when nothing does, it says so. Rows with `href` open that page.
 */
export function AttentionList({
  items,
  className = "",
}: {
  items: AttentionItem[];
  /** Grid columns for wider screens, e.g. "md:grid-cols-2". */
  className?: string;
}) {
  const open = items.filter((item) => item.count > 0);

  if (open.length === 0) {
    return (
      <p className="flex items-center gap-3 rounded-card border border-border bg-surface px-4 py-3.5 text-body text-ink-muted">
        <CheckIcon className="size-6 shrink-0 text-success" />
        Nothing needs attention right now.
      </p>
    );
  }

  return (
    <ul className={`grid gap-2 ${className}`}>
      {open.map((item) => (
        <li key={item.label.other}>
          {item.href ? (
            <Link
              href={item.href}
              className={`${ROW} transition-colors hover:bg-surface-hover active:bg-surface-hover`}
            >
              <ItemContent item={item} />
              <ChevronRightIcon className="ml-auto size-5 shrink-0 text-ink-subtle" />
            </Link>
          ) : (
            <div className={ROW}>
              <ItemContent item={item} />
            </div>
          )}
        </li>
      ))}
    </ul>
  );
}

function ItemContent({ item }: { item: AttentionItem }) {
  return (
    <>
      <span
        aria-hidden="true"
        className={`flex size-10 shrink-0 items-center justify-center rounded-control ${TONES[item.tone ?? "neutral"]}`}
      >
        {item.icon}
      </span>
      <span className="flex flex-col">
        <span className="text-body text-ink">
          <strong className="text-heading font-semibold tabular-nums">
            {item.count}
          </strong>{" "}
          {item.count === 1 ? item.label.one : item.label.other}
        </span>
        {item.detail && (
          <span className="text-label text-ink-muted">{item.detail}</span>
        )}
      </span>
    </>
  );
}
