import type { Metadata } from "next";
import { StockStore } from "./StockStore";

export const metadata: Metadata = { title: "Stock · ReaderOps" };

/**
 * /stock (#95): Eyecon's stock at a glance. Totals by lens power (A-23), receiving a delivery
 * (A-18), low-stock thresholds (A-24), distributors below them (A-25), and the stock requests
 * distributors have sent (D-24).
 */
export default function StockPage() {
  return (
    <>
      <h1 className="text-title font-semibold">Stock</h1>
      <StockStore />
    </>
  );
}
