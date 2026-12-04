import type { Metadata } from "next";
import { BackLink } from "@/components/admin/BackLink";
import { AuditLog } from "./AuditLog";

export const metadata: Metadata = { title: "Audit log · ReaderOps" };

/** /settings/audit-log (#103, A-55, A-56): search every recorded change. Read only. */
export default function AuditLogPage() {
  return (
    <>
      <BackLink href="/settings">Settings</BackLink>
      <div className="flex flex-col gap-1">
        <h1 className="text-title font-semibold">Audit log</h1>
        <p className="max-w-reading text-ink-muted">
          Every change to distributors, stock, credit, prices, the protocol and
          referrals: who made it, when, and what changed. Entries can never be
          edited or deleted.
        </p>
      </div>
      <AuditLog />
    </>
  );
}
