import type { ReactNode } from "react";
import { AdminGuard } from "@/components/AdminGuard";
import { AppHeader } from "@/components/AppHeader";
import { OfflineBanner } from "@/components/OfflineBanner";

/**
 * Placeholder layout for admin pages under /admin (360 to 1920px, X-19).
 * The dashboard shell with sidebar replaces this in #87. Every page inside is guarded (#86).
 */
export default function AdminLayout({ children }: { children: ReactNode }) {
  return (
    <div className="flex flex-1 flex-col">
      {/* Admin works online only (docs/architecture.md), so say what is blocked. */}
      <OfflineBanner
        consequence="Changes cannot be saved until you reconnect."
        widthClassName="max-w-shell"
      />
      <AppHeader area="Admin" widthClassName="max-w-shell" />
      <main
        id="main"
        className="mx-auto flex w-full max-w-shell flex-1 flex-col gap-section px-gutter py-section"
      >
        <AdminGuard>{children}</AdminGuard>
      </main>
    </div>
  );
}
