import type { Metadata } from "next";
import { EmptyState } from "@readerops/ui/StateMessage";
import { Regions } from "./Regions";

export const metadata: Metadata = { title: "Regions · ReaderOps" };

/**
 * /regions (#94, A-01): the regions distributors work in. Creating, editing and listing work end
 * to end; assigning a distributor waits for the distributors endpoint (#20).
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
      <section className="flex flex-col gap-3">
        <h2 className="text-heading font-semibold">Assign distributors</h2>
        <EmptyState
          title="Coming soon"
          message="Choosing a distributor's region comes when the server can list distributors (#20)."
        />
      </section>
    </>
  );
}
