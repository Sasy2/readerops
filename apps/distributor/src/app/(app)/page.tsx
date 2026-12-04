import type { Metadata } from "next";
import { SampleDataNote, StatTiles } from "@readerops/ui/StatTiles";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { sampleDistributorSummary } from "@readerops/core/sampleData";
import { EarningsCard } from "@/components/EarningsCard";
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
