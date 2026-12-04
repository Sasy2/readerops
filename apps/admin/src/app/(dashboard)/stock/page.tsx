import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { PageHeader } from "@/components/admin/Page";
import { StockStore } from "./StockStore";

export const metadata: Metadata = { title: "Stock · ReaderOps" };

/**
 * /stock (#95): Eyecon's stock at a glance. Totals by lens power (A-23), receiving a delivery
 * (A-18), low-stock thresholds (A-24), distributors below them (A-25), stock sent to
 * distributors (#96, A-20), returns and write-offs (#97, A-26, A-27) and the stock requests distributors have sent (D-24).
 */
export default function StockPage() {
  return (
    <>
      <PageHeader
        section="stock"
        title="Stock"
        description="Reading glasses in Eyecon's store and with distributors, by lens power."
        actions={
          <>
            <ButtonLink
              href="/stock/return"
              variant="inverse"
              className="sm:w-auto"
            >
              Record a return
            </ButtonLink>
            <ButtonLink
              href="/stock/write-off"
              variant="inverse"
              className="sm:w-auto"
            >
              Write off
            </ButtonLink>
            <ButtonLink href="/stock/allocate" className="sm:w-auto">
              Send stock
            </ButtonLink>
          </>
        }
      />
      <StockStore />
    </>
  );
}
