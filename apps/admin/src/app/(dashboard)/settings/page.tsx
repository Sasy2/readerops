import type { Metadata } from "next";
import Link from "next/link";
import { ChevronRightIcon } from "@readerops/ui/icons";
import { Card } from "@readerops/ui/Card";
import { AdminsSection } from "./AdminsSection";
import { PriceSettingsForm } from "./PriceSettingsForm";
import { SmsTemplates } from "./SmsTemplates";

export const metadata: Metadata = { title: "Settings · ReaderOps" };

/**
 * /settings (#103): administration. Prices and commission (#100, A-15 to A-17), admins with
 * invite and remove (A-52, A-53), the SMS texts (A-57), and a link to the audit log (A-55).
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

      <AdminsSection />
      <SmsTemplates />

      <section aria-labelledby="audit-heading" className="flex flex-col gap-3">
        <h2 id="audit-heading" className="text-heading font-semibold">
          Audit log
        </h2>
        <Link
          href="/settings/audit-log"
          className="flex min-h-touch items-center justify-between gap-3 rounded-card border border-border bg-surface px-4 py-4 hover:bg-surface-subtle"
        >
          <span className="flex flex-col">
            <span className="font-semibold text-accent">
              Open the audit log
            </span>
            <span className="text-label text-ink-muted">
              Search every change by person, action and date.
            </span>
          </span>
          <ChevronRightIcon
            aria-hidden="true"
            className="size-5 shrink-0 text-ink-subtle"
          />
        </Link>
      </section>
    </>
  );
}
