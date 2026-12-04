import type { Metadata } from "next";
import { BackLink } from "@/components/admin/BackLink";
import { AuditLog } from "./AuditLog";
import { PageHeader } from "@/components/admin/Page";

export const metadata: Metadata = { title: "Audit log · ReaderOps" };

/** /settings/audit-log (#103, A-55, A-56): search every recorded change. Read only. */
export default function AuditLogPage() {
  return (
    <>
      <BackLink href="/settings">Settings</BackLink>
      <PageHeader
        section="settings"
        title="Audit log"
        description="Every change to distributors, stock, credit, prices, the protocol and referrals: who made it, when, and what changed. Entries can never be edited or deleted."
      />
      <AuditLog />
    </>
  );
}
