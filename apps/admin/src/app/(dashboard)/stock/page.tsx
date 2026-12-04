import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { StockStore } from "./StockStore";

export const metadata: Metadata = { title: "Stock · ReaderOps" };

/**
 * /stock (#95): Eyecon's stock at a glance. Totals by lens power (A-23), receiving a delivery
 * (A-18), low-stock thresholds (A-24), distributors below them (A-25), stock sent to
 * distributors (#96, A-20) and the stock requests distributors have sent (D-24).
 */
export default function StockPage() {
  return (
    <>
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-title font-semibold">Stock</h1>
        <div className="sm:w-64">
          <ButtonLink href="/stock/allocate" variant="tinted">
            Send stock
          </ButtonLink>
        </div>
      </div>
      <StockStore />
    </>
  );
}
