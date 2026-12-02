import type { Metadata } from "next";
import { AttentionList } from "@/components/dashboard/AttentionList";
import { ButtonLink } from "@/components/ui/ButtonLink";
import { SampleDataNote, StatTiles } from "@/components/dashboard/StatTiles";
import {
  AlertIcon,
  BoxIcon,
  FlagIcon,
  PeopleIcon,
  WalletIcon,
} from "@/components/ui/icons";
import { formatCedis, sampleAdminSummary } from "@/lib/sampleData";

export const metadata: Metadata = { title: "Admin · ReaderOps" };

/**
 * /admin: what needs an admin's attention across the programme, then this week's totals.
 * Each item opens the section where it is handled; detailed charts live in Analytics (#113). Admins manage the programme; they never screen.
 * Sample data until the endpoints exist.
 */
export default function AdminHomePage() {
  const summary = sampleAdminSummary();

  return (
    <>
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-title font-semibold">Dashboard</h1>
        <div className="sm:w-56">
          <ButtonLink href="/admin/distributors" variant="tinted">
            View all distributors
          </ButtonLink>
        </div>
      </div>

      <section
        aria-labelledby="attention-heading"
        className="flex flex-col gap-3"
      >
        <h2 id="attention-heading" className="text-heading font-semibold">
          Needs attention
        </h2>
        <AttentionList
          className="md:grid-cols-2 xl:grid-cols-3"
          items={[
            {
              icon: <FlagIcon className="size-5" />,
              count: summary.flagsToReview,
              label: {
                one: "quality flag to review",
                other: "quality flags to review",
              },
              tone: "warning",
              href: "/admin/analytics",
            },
            {
              icon: <AlertIcon className="size-5" />,
              count: summary.lowStockPowers,
              label: {
                one: "lens power low in the store",
                other: "lens powers low in the store",
              },
              tone: "warning",
              href: "/admin/stock",
            },
            {
              icon: <BoxIcon className="size-5" />,
              count: summary.allocationsUnconfirmed,
              label: {
                one: "allocation not confirmed",
                other: "allocations not confirmed",
              },
              href: "/admin/stock",
            },
            {
              icon: <WalletIcon className="size-5" />,
              count: summary.overdueCredit.distributors,
              label: {
                one: "distributor with overdue credit",
                other: "distributors with overdue credit",
              },
              detail: `${formatCedis(summary.overdueCredit.cedis)} overdue`,
              tone: "warning",
              href: "/admin/credit",
            },
            {
              icon: <PeopleIcon className="size-5" />,
              count: summary.openReferrals,
              label: { one: "open referral", other: "open referrals" },
              href: "/admin/referrals",
            },
            {
              icon: <WalletIcon className="size-5" />,
              count: summary.payoutsDue.distributors,
              label: {
                one: "distributor to pay",
                other: "distributors to pay",
              },
              detail: `${formatCedis(summary.payoutsDue.cedis)} due this cycle`,
              href: "/admin/payouts",
            },
          ]}
        />
      </section>

      <section aria-labelledby="week-heading" className="flex flex-col gap-3">
        <h2 id="week-heading" className="text-heading font-semibold">
          This week
        </h2>
        <StatTiles
          className="grid-cols-2 md:grid-cols-4"
          stats={[
            { value: String(summary.week.screenings), label: "Screenings" },
            { value: String(summary.week.sales), label: "Sales" },
            {
              value: String(summary.week.activeDistributors),
              label: "Active distributors",
            },
            {
              value: `${summary.week.referralRatePercent}%`,
              label: "Referred to eye care",
            },
          ]}
        />
        <SampleDataNote />
      </section>
    </>
  );
}
