import type { Metadata } from "next";
import { ReferralsBoard } from "./ReferralsBoard";
import { PageHeader } from "@/components/admin/Page";

export const metadata: Metadata = { title: "Referrals · ReaderOps" };

/**
 * /referrals (#101, A-45 to A-47): every customer referred to eye care, longest waiting first,
 * so each one is followed up: assign someone, then close it with how it ended.
 */
export default function ReferralsPage() {
  return (
    <>
      <PageHeader
        section="referrals"
        title="Referrals"
        description="Customers the screening sent to an eye care professional. Make sure someone checks that each one went."
      />
      <ReferralsBoard />
    </>
  );
}
