import type { Metadata } from "next";
import { Regions } from "./Regions";
import { PageHeader } from "@/components/admin/Page";

export const metadata: Metadata = { title: "Regions · ReaderOps" };

/**
 * /regions (#94, A-01): the regions distributors work in. A distributor's region is set on their
 * own page (#92, A-07).
 */
export default function RegionsPage() {
  return (
    <>
      <PageHeader
        section="regions"
        title="Regions"
        description="Group distributors by the area they work in."
      />
      <Regions />
    </>
  );
}
