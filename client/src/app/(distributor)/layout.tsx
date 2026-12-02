import type { ReactNode } from "react";

/**
 * Placeholder layout for distributor pages under /app (phone first, 360px up).
 * The app shell with bottom navigation replaces this in #90; the route guard comes in #89.
 */
export default function DistributorLayout({
  children,
}: {
  children: ReactNode;
}) {
  return (
    <div className="flex flex-1 flex-col">
      <header className="border-b border-border bg-surface px-gutter py-3">
        <p className="text-heading font-semibold">ReaderOps</p>
      </header>
      <main
        id="main"
        className="mx-auto flex w-full max-w-reading flex-1 flex-col gap-section px-gutter py-section"
      >
        {children}
      </main>
    </div>
  );
}
