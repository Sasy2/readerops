import type { ReactNode } from "react";
import { AppHeader } from "@/components/AppHeader";
import { DistributorGuard } from "@/components/distributor/DistributorGuard";
import { OfflineBanner } from "@/components/OfflineBanner";

/**
 * Layout for distributor pages under /app (phone first, 360px up). Every page is guarded (#89):
 * only a signed-in, active distributor sees it. The app shell with bottom navigation replaces
 * this frame in #90.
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
        <DistributorGuard>{children}</DistributorGuard>
      </main>
    </div>
  );
}
