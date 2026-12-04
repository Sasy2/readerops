import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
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
      <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <h1 className="text-title font-semibold">Stock</h1>
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:w-[36rem]">
          <ButtonLink href="/stock/allocate" variant="tinted">
            Send stock
          </ButtonLink>
          <ButtonLink href="/stock/return" variant="tinted">
            Record a return
          </ButtonLink>
          <ButtonLink href="/stock/write-off" variant="tinted">
            Write off
          </ButtonLink>
        </div>
      </div>
      <StockStore />
    </>
  );
}
