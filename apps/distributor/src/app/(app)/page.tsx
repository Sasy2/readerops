import type { Metadata } from "next";
import { SampleDataNote, StatTiles } from "@readerops/ui/StatTiles";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { AlertIcon, BoxIcon, PeopleIcon, SyncIcon } from "@readerops/ui/icons";
import { sampleDistributorSummary } from "@readerops/core/sampleData";
import { EarningsCard } from "@/components/EarningsCard";
import {
  formatCedis,
  sampleDistributorSummary,
} from "@readerops/core/sampleData";
import { HomeAttention } from "@/components/HomeAttention";

export const metadata: Metadata = { title: "Home · ReaderOps" };

/**
 * /app: the distributor's home. The screening comes first because it is their core job; below
 * it, what needs their attention and how the month is going. Stock items are real (#108); the
 * rest is sample data until the endpoints exist.
 */
export default function DistributorHomePage() {
  const summary = sampleDistributorSummary();

  return (
    <>
      <section
        aria-labelledby="screening-heading"
        className="flex flex-col gap-4 rounded-sheet bg-accent p-5 text-surface shadow-elevated"
      >
        <div className="flex flex-col gap-1">
          <h1 id="screening-heading" className="text-title font-semibold">
            Near vision screening
          </h1>
          <p>Check how well a customer reads up close.</p>
        </div>
        <ButtonLink href="/test" variant="inverse">
          Start screening
        </ButtonLink>
      </section>

      <section
        aria-labelledby="attention-heading"
        className="flex flex-col gap-3"
      >
        <h2 id="attention-heading" className="text-heading font-semibold">
          Needs attention
        </h2>
        <AttentionList
          items={[
            {
              icon: <BoxIcon className="size-5" />,
              count: summary.allocationsToConfirm,
              label: {
                one: "stock delivery to confirm",
                other: "stock deliveries to confirm",
              },
            },
            {
              icon: <AlertIcon className="size-5" />,
              count: summary.lowStock.length,
              label: {
                one: "lens power running low",
                other: "lens powers running low",
              },
              detail:
                lowStock && `${lowStock.lensPower}: ${lowStock.left} left`,
              tone: "warning",
            },
            {
              icon: <PeopleIcon className="size-5" />,
              count: summary.referralsToFollowUp,
              label: {
                one: "referred customer to follow up",
                other: "referred customers to follow up",
              },
              href: "/referrals",
            },
            {
              icon: <SyncIcon className="size-5" />,
              count: summary.waitingToSync,
              label: {
                one: "record not sent yet",
                other: "records not sent yet",
              },
              detail: "They send when you are online.",
            },
          ]}
        <HomeAttention
          referralsToFollowUp={summary.referralsToFollowUp}
          waitingToSync={summary.waitingToSync}
        />
      </section>

      <section aria-labelledby="month-heading" className="flex flex-col gap-3">
        <h2 id="month-heading" className="text-heading font-semibold">
          This month
        </h2>
        {/* #121: each count with last month's under it, so the change reads at a glance. */}
        <StatTiles
          className="grid-cols-3"
          stats={[
            {
              value: String(summary.month.screenings),
              label: "Screenings",
              note: `Last month ${summary.lastMonth.screenings}`,
            },
            {
              value: String(summary.month.sales),
              label: "Sales",
              note: `Last month ${summary.lastMonth.sales}`,
            },
            {
              value: String(summary.month.walkAways),
              label: "Walk-aways",
              note: `Last month ${summary.lastMonth.walkAways}`,
            },
            {
              value: formatCedis(summary.month.earnedCedis),
              label: "Earned",
              note: `${formatCedis(summary.month.verifiedCedis)} verified so far`,
              wide: true,
            },
            { value: String(summary.month.screenings), label: "Screenings" },
            { value: String(summary.month.sales), label: "Sales" },
          ]}
        />
        <EarningsCard
          earnedCedis={summary.month.earnedCedis}
          verifiedCedis={summary.month.verifiedCedis}
        />
        <SampleDataNote />
      </section>
    </>
  );
}
