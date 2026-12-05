import type { Metadata } from "next";
import { Analytics } from "./Analytics";

export const metadata: Metadata = { title: "Analytics · ReaderOps" };

/**
 * /analytics: how the programme is doing (#113, A-29 to A-33), the D-Prize report numbers
 * (#114, A-34) and their CSV (#116, A-35), from GET /api/admin/metrics/usage and /dprize.
 * Counts only, never names. The header lives in `Analytics`, since its CSV button depends on
 * what is shown.
 */
export default function AnalyticsPage() {
  return <Analytics />;
}
