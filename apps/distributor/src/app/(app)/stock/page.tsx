import type { Metadata } from "next";
import { EmptyState } from "@readerops/ui/StateMessage";
import { StockRequests } from "./StockRequests";

export const metadata: Metadata = { title: "Stock · ReaderOps" };

/**
 * /stock (#108): ask Eyecon for more stock (D-24) and see what you asked for. Stock by lens
 * power, the low-stock warning and confirming deliveries wait for the server (#39).
 */
export default function StockPage() {
  return (
    <>
      <h1 className="text-title font-semibold">Stock</h1>
      <StockRequests />
      <section aria-labelledby="mine-heading" className="flex flex-col gap-3">
        <h2 id="mine-heading" className="text-heading font-semibold">
          My glasses
        </h2>
        <EmptyState
          title="Coming soon"
          message="How many glasses you have, and confirming a delivery, come next (#39)."
        />
      </section>
    </>
  );
}
