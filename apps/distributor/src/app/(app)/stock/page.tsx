import type { Metadata } from "next";
import { StockRequests } from "./StockRequests";

export const metadata: Metadata = { title: "Stock · ReaderOps" };

/**
 * /stock (#108, D-24): ask Eyecon for more pairs, and see what you asked for. Your stock by lens
 * power and confirming deliveries come with the server's #39.
 */
export default function StockPage() {
  return (
    <>
      <h1 className="text-title font-semibold">Stock</h1>
      <p className="rounded-card border border-border bg-surface px-4 py-3 text-ink-muted">
        Soon you will also see the glasses you hold and confirm deliveries here.
      </p>
      <StockRequests />
    </>
  );
}
