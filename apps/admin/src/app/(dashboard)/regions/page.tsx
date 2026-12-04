import type { Metadata } from "next";
import Link from "next/link";
import { Regions } from "./Regions";

export const metadata: Metadata = { title: "Regions · ReaderOps" };

/**
 * /regions (#94, A-01): the regions distributors work in. A distributor's region is set on their
 * own page (#92, A-07).
 */
export default function RegionsPage() {
  return (
    <>
      <div className="flex flex-col gap-1">
        <h1 className="text-title font-semibold">Regions</h1>
        <p className="text-ink-muted">
          Group distributors by the area they work in.
        </p>
      </div>
      <Regions />
      <p className="text-ink-muted">
        To move a distributor to another region, open them in{" "}
        <Link
          href="/distributors"
          className="font-semibold text-accent underline"
        >
          Distributors
        </Link>{" "}
        and choose Change.
      </p>
    </>
  );
}
