import type { ReactNode } from "react";

/**
 * Placeholder layout for admin pages under /admin (360 to 1920px, X-19).
 * The dashboard shell with sidebar replaces this in #87; the route guard comes in #86.
 */
export default function AdminLayout({ children }: { children: ReactNode }) {
  return (
    <div className="flex flex-1 flex-col">
      <header className="border-b border-border bg-surface px-gutter py-3">
        <p className="text-heading font-semibold">ReaderOps Admin</p>
      </header>
      <main
        id="main"
        className="mx-auto flex w-full max-w-shell flex-1 flex-col gap-section px-gutter py-section"
      >
        {children}
      </main>
    </div>
  );
}
