import type { Metadata } from "next";
import { Card } from "@readerops/ui/Card";
import { EmptyState } from "@readerops/ui/StateMessage";
import { InviteAdminForm } from "./InviteAdminForm";
import { PriceSettingsForm } from "./PriceSettingsForm";

export const metadata: Metadata = { title: "Settings · ReaderOps" };

/**
 * /settings (#103): administration. Prices and commission (#100, A-15 to A-17) and inviting
 * admins (A-52) work end to end. The rest waits for its endpoint: listing and removing admins
 * (#167), the audit log (#18) and SMS templates (#49).
 */
export default function SettingsPage() {
  return (
    <>
      <h1 className="text-title font-semibold">Settings</h1>

      <section aria-labelledby="prices-heading" className="flex flex-col gap-3">
        <div className="flex flex-col gap-1">
          <h2 id="prices-heading" className="text-heading font-semibold">
            Prices and commission
          </h2>
          <p className="text-ink-muted">
            The amounts every sale, payout and stock debt is worked out with.
          </p>
        </div>
        <Card>
          <PriceSettingsForm />
        </Card>
      </section>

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
      <ComingSoon
        heading="Audit log"
        message="Search every change by person, action and date (#18)."
      />
      <ComingSoon
        heading="SMS templates"
        message="Edit the receipt, referral and reminder messages (#49)."
      />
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
