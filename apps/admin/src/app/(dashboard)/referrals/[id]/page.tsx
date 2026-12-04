import type { Metadata } from "next";
import { BackLink } from "@/components/admin/BackLink";
import { ReferralDetail } from "./ReferralDetail";
import { PageHeader } from "@/components/admin/Page";

export const metadata: Metadata = { title: "Referral · ReaderOps" };

// The id is only known at request time and the guard reads the URL, so this page cannot have a
// prerendered shell; it renders on request (Next 16 Cache Components, docs: route-segment-config/instant).
export const instant = false;

type Props = { params: Promise<{ id: string }> };

/**
 * /referrals/<id> (#232, A-45 to A-47, C-09): one referral in full, with its follow-up actions
 * and the customer's request to delete their personal data.
 */
export default async function ReferralPage({ params }: Props) {
  const { id } = await params;
  return (
    <>
      <BackLink href="/referrals">All referrals</BackLink>
      <PageHeader section="referrals" title="Referral" />
      <ReferralDetail id={id} />
    </>
  );
}
