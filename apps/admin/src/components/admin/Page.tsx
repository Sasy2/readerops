import type { ReactNode } from "react";
import { ADMIN_SECTIONS, type AdminSection } from "./adminSections";

/**
 * The building blocks every admin page is made of, so pages read the same way: a header that
 * says where you are and what you can start, figures that sum the page up, then one white
 * panel per section with its title inside. Panels sit on the mist canvas, separated by space,
 * never by borders or shadows.
 */

/**
 * Page title with the section's icon on the accent tint, one sentence on what the page is for,
 * and the page's actions on the right (stacked under it on phones; give them `sm:w-auto`).
 */
export function PageHeader({
  section,
  title,
  description,
  actions,
}: {
  /** Picks the icon; leave out for pages that are not a menu section. */
  section?: AdminSection;
  title: string;
  description?: ReactNode;
  actions?: ReactNode;
}) {
  const Icon = section ? ADMIN_SECTIONS[section].icon : null;

  return (
    <div className="flex flex-col gap-4 pt-2 lg:flex-row lg:items-end lg:justify-between">
      <div className="flex items-start gap-4">
        {Icon && (
          <span
            aria-hidden="true"
            className="flex size-14 shrink-0 items-center justify-center rounded-card bg-linear-to-br from-accent to-accent-deep text-surface"
          >
            <Icon className="size-7" />
          </span>
        )}
        <div className="flex flex-col gap-1">
          <h1 className="text-[2rem] leading-tight font-semibold tracking-[-0.025em]">
            {title}
          </h1>
          {description && (
            <p className="max-w-reading text-ink-muted">{description}</p>
          )}
        </div>
      </div>
      {actions && (
        <div className="flex flex-col gap-2 sm:flex-row lg:shrink-0">
          {actions}
        </div>
      )}
    </div>
  );
}

/**
 * One section of a page: a white panel with its title, an optional count chip and description,
 * and an optional action on the right, then the content.
 */
export function Panel({
  id,
  title,
  description,
  count,
  action,
  children,
  className = "",
}: {
  /** Heading id, so the panel is labelled by its title. */
  id: string;
  title: string;
  description?: string;
  /** A number to show beside the title, e.g. how many rows. */
  count?: number;
  action?: ReactNode;
  children: ReactNode;
  className?: string;
}) {
  return (
    <section
      aria-labelledby={id}
      className={`flex min-w-0 flex-col gap-4 rounded-sheet glass p-4 sm:p-5 ${className}`}
    >
      <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div className="flex flex-col gap-0.5">
          <h2
            id={id}
            className="flex items-center gap-2 text-heading font-semibold"
          >
            {title}
            {count !== undefined && (
              <span className="rounded-pill bg-accent-tint px-2 py-0.5 text-caption font-semibold text-accent tabular-nums">
                {count}
              </span>
            )}
          </h2>
          {description && (
            <p className="text-label text-ink-muted">{description}</p>
          )}
        </div>
        {action && <div className="sm:shrink-0">{action}</div>}
      </div>
      {children}
    </section>
  );
}

export type Figure = {
  label: string;
  value: string;
  /** A short line under the value. */
  note?: string;
};

/**
 * The page's figures in a row. The first is the lead figure, on deep teal, so the number the
 * page is about is seen first; the rest are glass.
 */
export function Figures({ items }: { items: Figure[] }) {
  return (
    <dl className="grid gap-3 sm:grid-cols-[repeat(auto-fit,minmax(13rem,1fr))]">
      {items.map((item, index) => {
        const lead = index === 0;
        return (
          <div
            key={item.label}
            className={`flex flex-col gap-3 rounded-sheet p-5 ${
              lead ? "bg-accent-deep text-surface" : "glass"
            }`}
          >
            <dt
              className={`text-label ${lead ? "text-surface/80" : "text-ink-muted"}`}
            >
              {item.label}
            </dt>
            <dd className="text-[2.25rem] leading-none font-semibold tracking-[-0.03em] tabular-nums">
              {item.value}
            </dd>
            {item.note && (
              <dd
                className={`text-label ${lead ? "text-surface/80" : "text-ink-muted"}`}
              >
                {item.note}
              </dd>
            )}
          </div>
        );
      })}
    </dl>
  );
}
