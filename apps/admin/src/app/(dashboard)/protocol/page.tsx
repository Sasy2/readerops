import type { Metadata } from "next";
import { ProtocolVersions } from "./ProtocolVersions";
import { PageHeader } from "@/components/admin/Page";

export const metadata: Metadata = { title: "Protocol · ReaderOps" };

/**
 * /protocol (#99, A-12 to A-14): which protocol version screenings use now, every version
 * before it, and a way to start a new draft.
 */
export default function ProtocolPage() {
  return (
    <>
      <PageHeader
        section="protocol"
        title="Protocol"
        description="Every number the near vision screening uses. Changes are made in a draft and only reach distributors once a reviewer has checked it and it is published."
      />
      <ProtocolVersions />
    </>
  );
}
