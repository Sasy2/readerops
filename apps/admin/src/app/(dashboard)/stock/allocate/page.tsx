import type { Metadata } from "next";
import { Suspense } from "react";
import { LoadingState } from "@readerops/ui/StateMessage";
import { BackLink } from "@/components/admin/BackLink";
import { AllocateStock } from "./AllocateStock";

export const metadata: Metadata = { title: "Send stock · ReaderOps" };

/**
 * /stock/allocate (#96, A-19, A-61): send stock from the store to a distributor, with the day
 * they must pay for it. `?distributor=<id>` chooses the distributor, from their page.
 */
export default function AllocatePage() {
  return (
    <div className="flex w-full max-w-reading flex-col gap-section">
      <BackLink href="/stock">Stock</BackLink>
      <div className="flex flex-col gap-1">
        <h1 className="text-title font-semibold">Send stock</h1>
        <p className="text-ink-muted">
          The store keeps the pairs until the distributor confirms what arrived.
        </p>
      </div>
      {/* The chosen distributor comes from the URL, which is only known in the browser. */}
      <Suspense fallback={<LoadingState />}>
        <AllocateStock />
      </Suspense>
    </div>
  );
}
