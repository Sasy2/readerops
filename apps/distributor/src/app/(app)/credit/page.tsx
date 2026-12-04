import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { Credit } from "./Credit";

export const metadata: Metadata = { title: "What you owe · ReaderOps" };

/**
 * /credit (#110, #228, D-41 to D-43): what the distributor owes Eyecon for stock, opened from
 * Profile → Your money.
 */
export default function CreditPage() {
  return (
    <>
      <h1 className="text-title font-semibold">What you owe</h1>
      <Credit />
      <ButtonLink href="/profile" variant="tinted">
        Back to profile
      </ButtonLink>
    </>
  );
}
