import type { Metadata } from "next";
import { BackLink } from "@/components/admin/BackLink";
import { AllocationDetail } from "./AllocationDetail";

export const metadata: Metadata = { title: "Allocation · ReaderOps" };

// The id is only known at request time and the guard reads the URL, so this page cannot have a
// prerendered shell; it renders on request (Next 16 Cache Components, docs: route-segment-config/instant).
export const instant = false;

type Props = { params: Promise<{ id: string }> };

/** /stock/allocations/<id> (#232, A-19 to A-21, A-41, A-61): one stock delivery in full. */
export default async function AllocationPage({ params }: Props) {
  const { id } = await params;
  return (
    <>
      <BackLink href="/stock">Stock</BackLink>
      <AllocationDetail id={id} />
    </>
  );
}
