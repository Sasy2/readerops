import type { Metadata } from "next";
import { Suspense } from "react";
import { LoadingState } from "@readerops/ui/StateMessage";
import { BackLink } from "@/components/admin/BackLink";
import { StockAdjustment } from "../StockAdjustment";

export const metadata: Metadata = { title: "Record a return · ReaderOps" };

/** /stock/return (#97, A-26). `?distributor=<id>` chooses the distributor, from their page. */
export default function ReturnStockPage() {
  return (
    <div className="flex w-full max-w-reading flex-col gap-section">
      <BackLink href="/stock">Stock</BackLink>
      <div className="flex flex-col gap-1">
        <h1 className="text-title font-semibold">Record a return</h1>
        <p className="text-ink-muted">
          Pairs a distributor brings back go into the store. What they owe goes
          down by what they paid for them.
        </p>
      </div>
      {/* The chosen distributor comes from the URL, which is only known in the browser. */}
      <Suspense fallback={<LoadingState />}>
        <StockAdjustment kind="return" />
      </Suspense>
    </div>
  );
}
