import type { Metadata } from "next";
import { BackLink } from "@/components/admin/BackLink";
import { ProtocolEditor } from "./ProtocolEditor";

export const metadata: Metadata = { title: "Protocol version · ReaderOps" };

// The id is only known at request time and the guard reads the URL, so this page cannot have a
// prerendered shell; it renders on request (Next 16 Cache Components, docs: route-segment-config/instant).
export const instant = false;

type Props = { params: Promise<{ id: string }> };

/** /protocol/<id> (#99): edit and publish a draft, or read a published version (A-68). */
export default async function ProtocolVersionPage({ params }: Props) {
  const { id } = await params;
  return (
    <>
      <BackLink href="/protocol">All versions</BackLink>
      <ProtocolEditor id={id} />
    </>
  );
}
