import type { Metadata } from "next";
import { Card } from "@readerops/ui/Card";
import { EmptyState } from "@readerops/ui/StateMessage";
import { AuditLog } from "./AuditLog";
import { InviteAdminForm } from "./InviteAdminForm";
import { SmsTemplates } from "./SmsTemplates";

export const metadata: Metadata = { title: "Settings · ReaderOps" };

/**
 * /settings (#103): administration. Inviting admins (A-52), the audit log (A-55) and SMS templates
 * (A-57) work end to end. Listing and removing admins waits for its endpoint (#167).
 */
export default function SettingsPage() {
  return (
    <>
      <h1 className="text-title font-semibold">Settings</h1>

      <section aria-labelledby="invite-heading" className="flex flex-col gap-3">
        <div className="flex flex-col gap-1">
          <h2 id="invite-heading" className="text-heading font-semibold">
            Invite an admin
          </h2>
          <p className="text-ink-muted">
            Admins can manage distributors, stock, the screening protocol and
            payouts.
          </p>
        </div>
        <Card>
          <InviteAdminForm />
        </Card>
      </section>

      <ComingSoon
        heading="Admins"
        message="The list of admins, with Remove, comes when the server can list them (#167)."
      />
      <section aria-labelledby="sms-heading" className="flex flex-col gap-3">
        <div className="flex flex-col gap-1">
          <h2 id="sms-heading" className="text-heading font-semibold">
            SMS templates
          </h2>
          <p className="text-ink-muted">
            The texts customers and distributors receive. Words in braces, like
            {" {distributor_name}"}, are filled in when each SMS is sent.
          </p>
        </div>
        <SmsTemplates />
      </section>

      <section aria-labelledby="audit-heading" className="flex flex-col gap-3">
        <div className="flex flex-col gap-1">
          <h2 id="audit-heading" className="text-heading font-semibold">
            Audit log
          </h2>
          <p className="text-ink-muted">
            Every change to stock and settings, newest first. Entries cannot be
            edited or deleted.
          </p>
        </div>
        <AuditLog />
      </section>
    </>
  );
}

function ComingSoon({
  heading,
  message,
}: {
  heading: string;
  message: string;
}) {
  return (
    <section className="flex flex-col gap-3">
      <h2 className="text-heading font-semibold">{heading}</h2>
      <EmptyState title="Coming soon" message={message} />
    </section>
  );
}
