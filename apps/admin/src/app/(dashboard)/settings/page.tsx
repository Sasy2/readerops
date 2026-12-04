import type { Metadata } from "next";
import { History, MessageSquareText, type LucideIcon } from "lucide-react";
import Link from "next/link";
import { ChevronRightIcon } from "@readerops/ui/icons";
import { AdminsSection } from "./AdminsSection";
import { PriceSettingsForm } from "./PriceSettingsForm";
import { SmsTemplates } from "./SmsTemplates";
import { PageHeader, Panel } from "@/components/admin/Page";

export const metadata: Metadata = { title: "Settings · ReaderOps" };

/**
 * /settings (#103): administration. Prices and commission (#100, A-15 to A-17), admins with
 * invite and remove (A-52, A-53), the SMS texts (A-57), and links to the audit log (A-55) and
 * the SMS log (A-58).
 */
export default function SettingsPage() {
  return (
    <>
      <PageHeader
        section="settings"
        title="Settings"
        description="Prices, who has admin access, the texts ReaderOps sends, and the records it keeps."
      />

      <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-section xl:grid-cols-2">
        <Panel
          id="prices-heading"
          title="Prices and commission"
          description="The amounts every sale, payout and stock debt is worked out with."
        >
          <PriceSettingsForm />
        </Panel>
        <AdminsSection />
      </div>

      <SmsTemplates />

      <section
        aria-labelledby="records-heading"
        className="flex flex-col gap-3"
      >
        <h2 id="records-heading" className="sr-only">
          Records
        </h2>
        <ul className="grid gap-3 md:grid-cols-2">
          <li>
            <RecordLink
              href="/settings/audit-log"
              icon={History}
              title="Audit log"
              detail="Search every change by person, action and date."
            />
          </li>
          <li>
            <RecordLink
              href="/settings/sms-messages"
              icon={MessageSquareText}
              title="SMS log"
              detail="Every text message sent, and whether it went."
            />
          </li>
        </ul>
      </section>
    </>
  );
}

/** A read-only record kept elsewhere, opened from Settings. */
function RecordLink({
  href,
  icon: Icon,
  title,
  detail,
}: {
  href: string;
  icon: LucideIcon;
  title: string;
  detail: string;
}) {
  return (
    <Link
      href={href}
      className="group flex min-h-touch items-center gap-4 rounded-sheet bg-surface p-5 transition-colors hover:bg-accent-tint"
    >
      <span
        aria-hidden="true"
        className="flex size-11 shrink-0 items-center justify-center rounded-card bg-accent-tint text-accent transition-colors group-hover:bg-accent group-hover:text-surface"
      >
        <Icon className="size-5" />
      </span>
      <span className="flex flex-1 flex-col">
        <span className="font-semibold">{title}</span>
        <span className="text-label text-ink-muted">{detail}</span>
      </span>
      <ChevronRightIcon
        aria-hidden="true"
        className="size-5 shrink-0 text-ink-subtle"
      />
    </Link>
  );
}
