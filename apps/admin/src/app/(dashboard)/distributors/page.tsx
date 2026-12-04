import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { DistributorList } from "./DistributorList";

export const metadata: Metadata = { title: "Distributors · ReaderOps" };

/**
 * /distributors (#92, A-01, A-02): every distributor with their status, the stock they hold and
 * when they were last active. Each row opens the distributor's page.
 */
export default function DistributorsPage() {
  return (
    <>
      <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div className="flex flex-col gap-1">
          <h1 className="text-title font-semibold">Distributors</h1>
          <p className="text-ink-muted">
            The people who run near vision screenings in their community.
          </p>
        </div>
        <div className="sm:w-64">
          <ButtonLink href="/distributors/new">
            Register a distributor
          </ButtonLink>
        </div>
      </div>
      <DistributorList />
    </>
  );
}
