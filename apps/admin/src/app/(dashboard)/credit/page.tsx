import type { Metadata } from "next";
import { CreditBalances } from "./CreditBalances";

export const metadata: Metadata = { title: "Credit · ReaderOps" };

/**
 * /credit (#98, A-59, A-64, A-65): what each distributor owes for stock, when it is due, and
 * who is late. Repayments are recorded on the distributor's page.
 */
export default function CreditPage() {
  return (
    <>
      <div className="flex flex-col gap-1">
        <h1 className="text-title font-semibold">Credit</h1>
        <p className="max-w-reading text-ink-muted">
          Distributors pay for stock after they receive it. Open someone to see
          their history or record cash they paid.
        </p>
      </div>
      <CreditBalances />
    </>
  );
}
