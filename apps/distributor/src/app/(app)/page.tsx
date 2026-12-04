import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { HomeAttention } from "@/components/HomeAttention";

export const metadata: Metadata = { title: "Home · ReaderOps" };

/**
 * /app: the distributor's home. The screening comes first because it is their core job; below
 * it, what needs their attention, all from the server (#234). Referrals (#42), records waiting
 * (#107) and the month's activity and earnings (#47, #58) join it once their data exists.
 */
export default function DistributorHomePage() {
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
        <HomeAttention />
      </section>
    </>
  );
}
