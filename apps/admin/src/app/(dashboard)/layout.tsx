import type { ReactNode } from "react";
import { AdminGuard } from "@/components/admin/AdminGuard";
import { OfflineBanner } from "@readerops/ui/OfflineBanner";

/**
 * Layout for admin pages under /admin (360 to 1920px, X-19). Every page is guarded (#86) and,
 * for a signed-in admin, framed by the sidebar or menu (#87).
 */
export default function AdminLayout({ children }: { children: ReactNode }) {
  return (
    <div className="flex flex-1 flex-col">
      {/* Admin works online only (docs/architecture.md), so say what is blocked. */}
      <OfflineBanner
        consequence="Changes cannot be saved until you reconnect."
        widthClassName="max-w-shell"
      />
      <AdminGuard>{children}</AdminGuard>
    </div>
  );
}
