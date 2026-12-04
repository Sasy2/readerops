"use client";

import { Button } from "./Button";

/**
 * "Page 2 of 5" with Previous and Next, for the server's 50-per-page lists (`ApiPage`). Shows
 * nothing when everything fits on one page. Only the buttons that lead somewhere are shown.
 */
export function Pager({
  label,
  page,
  lastPage,
  onChange,
  previousLabel = "Previous",
  nextLabel = "Next",
}: {
  /** Names the list for screen readers, e.g. "Distributor pages". */
  label: string;
  page: number;
  lastPage: number;
  onChange: (page: number) => void;
  previousLabel?: string;
  nextLabel?: string;
}) {
  if (lastPage <= 1) return null;

  return (
    <nav
      aria-label={label}
      className="flex flex-col items-center gap-3 sm:flex-row sm:justify-between"
    >
      <p className="text-label text-ink-muted">
        Page {page} of {lastPage}
      </p>
      <div className="flex w-full gap-3 sm:w-80">
        {page > 1 && (
          <Button variant="tinted" onClick={() => onChange(page - 1)}>
            {previousLabel}
          </Button>
        )}
        {page < lastPage && (
          <Button variant="tinted" onClick={() => onChange(page + 1)}>
            {nextLabel}
          </Button>
        )}
      </div>
    </nav>
  );
}
