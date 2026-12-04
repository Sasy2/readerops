import type { Metadata } from "next";
import { BackLink } from "@/components/admin/BackLink";
import { DistributorDetail } from "./DistributorDetail";

export const metadata: Metadata = { title: "Distributor · ReaderOps" };

// The id is only known at request time and the guard reads the URL, so this page cannot have a
// prerendered shell; it renders on request (Next 16 Cache Components, docs: route-segment-config/instant).
export const instant = false;

type Props = { params: Promise<{ id: string }> };

/** /distributors/<id> (#92, A-07, A-22): one distributor's details and the stock they hold. */
export default async function DistributorPage({ params }: Props) {
  const { id } = await params;
  return (
    <>
      <BackLink href="/distributors">All distributors</BackLink>
      <DistributorDetail id={id} />
    </>
  );
}
