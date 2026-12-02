import type { ReactNode } from "react";
import { AppHeader } from "@/components/AppHeader";
import { OfflineBanner } from "@/components/OfflineBanner";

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
      <OfflineBanner
        consequence="You can still do screenings."
        widthClassName="max-w-reading"
      />
      <AppHeader widthClassName="max-w-reading" />
      <main
        id="main"
        className="mx-auto flex w-full max-w-reading flex-1 flex-col gap-section px-gutter py-section"
      >
        {children}
      </main>
    </div>
  );
}
