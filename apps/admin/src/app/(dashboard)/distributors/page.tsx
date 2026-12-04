import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { DistributorList } from "./DistributorList";
import { PageHeader } from "@/components/admin/Page";

export const metadata: Metadata = { title: "Distributors · ReaderOps" };

/**
 * /distributors (#92, A-01, A-02): every distributor with their status, the stock they hold and
 * when they were last active. Each row opens the distributor's page.
 */
export default function DistributorsPage() {
  return (
    <>
      <PageHeader
        section="distributors"
        title="Distributors"
        description="The people who run near vision screenings in their community."
        actions={
          <ButtonLink href="/distributors/new" className="sm:w-auto">
            Register a distributor
          </ButtonLink>
        }
      />
      <DistributorList />
    </>
  );
}
