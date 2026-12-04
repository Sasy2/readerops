import type { ReactNode } from "react";
import { OfflineBanner } from "@readerops/ui/OfflineBanner";
import { DistributorGuard } from "@/components/DistributorGuard";

/**
 * Layout for every guarded distributor page (phone first, 360px up). DistributorGuard (#89)
 * shows the page only to a signed-in, active distributor, inside the app shell with the bottom
 * navigation (#90); everyone else sees why, in a plain frame.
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
      <DistributorGuard>{children}</DistributorGuard>
    </div>
  );
}
