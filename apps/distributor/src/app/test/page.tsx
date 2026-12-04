import type { Metadata } from "next";
import { Suspense } from "react";
import { LoadingState } from "@readerops/ui/StateMessage";
import { DistributorGuard } from "@/components/DistributorGuard";
import { ScreeningFlow } from "@/screening/ScreeningFlow";

export const metadata: Metadata = {
  title: "Near vision screening · ReaderOps",
};

/**
 * /test: the near vision screening (ticket #67), for a signed-in distributor only (#89): it starts
 * by choosing one of their customers (#105). The guard also loads the sign-in session, so every
 * API call carries the distributor's token, and a signed-in distributor still gets in offline.
 * It runs full screen, without the app's navigation (S-14). The customer goes in the URL as
 * `/test?customer=42`, and a reload carries on where it was (screening/checkpoint.ts). Without
 * internet the customer's details are typed in instead. Each screening is saved on the phone.
 *
 * Suspense: the flow reads `?customer=`, which is only known in the browser, so the page is
 * prerendered with this loading screen and the flow renders on the phone (still one cached
 * page for offline use, whatever the query).
 */
export default function TestPage() {
  return (
    <Suspense
      fallback={
        <main className="flex min-h-dvh flex-col justify-center bg-canvas">
          <LoadingState title="Opening the screening…" />
        </main>
      }
    >
      <DistributorGuard bare>
        <ScreeningFlow />
      </DistributorGuard>
    </Suspense>
  );
}
