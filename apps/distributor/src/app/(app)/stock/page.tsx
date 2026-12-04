import type { Metadata } from "next";
import { Suspense } from "react";
import { LoadingState } from "@readerops/ui/StateMessage";
import { Stock } from "./Stock";

export const metadata: Metadata = { title: "Stock · ReaderOps" };

/**
 * /stock (#108, D-22 to D-25): confirm deliveries from Eyecon, see the glasses held by lens
 * power with the low-stock warning, and ask for more. `?delivery=` and `?request=` open one
 * delivery or request (#232).
 *
 * Suspense: the page reads its query, which is only known in the browser, so it is prerendered
 * with this loading state.
 */
export default function StockPage() {
  return (
    <>
      <h1 className="text-title font-semibold">Stock</h1>
      <Suspense fallback={<LoadingState />}>
        <Stock />
      </Suspense>
    </>
  );
}
