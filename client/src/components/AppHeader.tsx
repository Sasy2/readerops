import { BrandMark } from "@/components/BrandMark";

/**
 * Top bar shared by the distributor and admin layouts until their shells land (#87, #90).
 * `area` names the side of the app ("Admin"), so nobody mistakes which one they are in.
 */
export function AppHeader({
  area,
  widthClassName,
}: {
  area?: string;
  /** Matches the page's content width, so the header lines up with it on wide screens. */
  widthClassName: string;
}) {
  return (
    <header className="border-b border-border bg-surface">
      <div
        className={`mx-auto flex min-h-14 w-full items-center gap-2.5 px-gutter ${widthClassName}`}
      >
        <BrandMark size={28} />
        <p className="text-heading font-semibold">ReaderOps</p>
        {area && (
          <p className="border-l border-border pl-2.5 text-heading text-ink-muted">
            {area}
          </p>
        )}
      </div>
    </header>
  );
}
