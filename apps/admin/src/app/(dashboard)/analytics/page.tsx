import type { Metadata } from "next";
import { PageHeader } from "@/components/admin/Page";
import { UsageMetricsView } from "./UsageMetricsView";

export const metadata: Metadata = { title: "Analytics · ReaderOps" };

/**
 * /analytics (#113, A-29 to A-33): how the programme is doing, from
 * GET /api/admin/metrics/usage. Counts only, never names.
 */
export default function AnalyticsPage() {
  return (
    <>
      <PageHeader
        section="analytics"
        title="Analytics"
        description="How many distributors are working, how much they screen, and what sells."
      />
      <UsageMetricsView />
    </>
  );
}
