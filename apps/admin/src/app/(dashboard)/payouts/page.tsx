import type { Metadata } from "next";
import { PageHeader } from "@/components/admin/Page";
import { Payouts } from "./Payouts";

export const metadata: Metadata = { title: "Payouts · ReaderOps" };

/**
 * /payouts (#102, A-48 to A-51): each finished month's commission statements, the CSV to pay
 * them with, and a record of each payment.
 */
export default function PayoutsPage() {
  return (
    <>
      <PageHeader
        section="payouts"
        title="Payouts"
        description="Pay distributors their commission for each finished month."
      />
      <Payouts />
    </>
  );
}
