import type { Metadata } from "next";
import { Stock } from "./Stock";

export const metadata: Metadata = { title: "Stock · ReaderOps" };

/**
 * /stock (#108, D-22 to D-25): confirm deliveries from Eyecon, see the glasses held by lens
 * power with the low-stock warning, and ask for more.
 */
export default function StockPage() {
  return (
    <>
      <h1 className="text-title font-semibold">Stock</h1>
      <Stock />
    </>
  );
}
