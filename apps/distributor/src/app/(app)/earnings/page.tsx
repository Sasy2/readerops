import type { Metadata } from "next";
import { Statements } from "./Statements";

export const metadata: Metadata = { title: "Earnings · ReaderOps" };

/** /earnings (#120): past monthly commission statements, opened from Profile. */
export default function EarningsPage() {
  return (
    <>
      <h1 className="text-title font-semibold">Earnings</h1>
      <Statements />
    </>
  );
}
