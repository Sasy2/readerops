import type { Metadata } from "next";
import { PageHeader } from "@/components/admin/Page";
import { Analytics } from "./Analytics";

export const metadata: Metadata = { title: "Analytics · ReaderOps" };

/**
 * /analytics: how the programme is doing (#113, A-29 to A-33) and the D-Prize report numbers
 * (#114, A-34), from GET /api/admin/metrics/usage and /dprize. Counts only, never names.
 */
export default function AnalyticsPage() {
  return (
    <>
      <PageHeader
        section="analytics"
        title="Analytics"
        description="How the programme is doing, and the numbers for the D-Prize report."
      />
      <Analytics />
    </>
  );
}
