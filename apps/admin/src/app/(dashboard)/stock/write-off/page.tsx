import type { Metadata } from "next";
import { Suspense } from "react";
import { LoadingState } from "@readerops/ui/StateMessage";
import { BackLink } from "@/components/admin/BackLink";
import { StockAdjustment } from "../StockAdjustment";
import { PageHeader } from "@/components/admin/Page";

export const metadata: Metadata = { title: "Write off stock · ReaderOps" };

/** /stock/write-off (#97, A-27). `?distributor=<id>` chooses the distributor, from their page. */
export default function WriteOffStockPage() {
  return (
    <div className="flex w-full max-w-reading flex-col gap-section">
      <BackLink href="/stock">Stock</BackLink>
      <PageHeader
        section="stock"
        title="Write off stock"
        description="Remove pairs that are lost, broken or stolen. A distributor still owes for stock written off from their care."
      />
      {/* The chosen distributor comes from the URL, which is only known in the browser. */}
      <Suspense fallback={<LoadingState />}>
        <StockAdjustment kind="write-off" />
      </Suspense>
    </div>
  );
}
