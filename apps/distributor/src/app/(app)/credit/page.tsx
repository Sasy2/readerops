import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { Credit } from "./Credit";
import { PageTitle } from "@/components/PageTitle";

export const metadata: Metadata = { title: "What you owe · ReaderOps" };

/**
 * /credit (#110, #228, D-41 to D-43): what the distributor owes Eyecon for stock, opened from
 * Profile → Your money.
 */
export default function CreditPage() {
  return (
    <>
      <PageTitle
        title="What you owe"
        subtitle="What you owe Eyecon for the stock you received."
      />
      <Credit />
      <ButtonLink href="/profile" variant="tinted">
        Back to profile
      </ButtonLink>
    </>
  );
}
