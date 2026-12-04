/**
 * A page's large title and one short line on what it is for, so every screen opens the same
 * way (one task per screen, in plain words).
 */
export function PageTitle({
  title,
  subtitle,
}: {
  title: string;
  subtitle?: string;
}) {
  return (
    <div className="flex flex-col gap-1 pt-2">
      <h1 className="text-[2rem] leading-tight font-semibold tracking-[-0.025em]">
        {title}
      </h1>
      {subtitle && <p className="text-ink-muted">{subtitle}</p>}
    </div>
  );
}
