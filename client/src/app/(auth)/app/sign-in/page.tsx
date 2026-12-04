import type { Metadata } from "next";
import { Suspense } from "react";
import { BrandMark } from "@/components/BrandMark";
import { DistributorSignInForm } from "./DistributorSignInForm";

export const metadata: Metadata = { title: "Sign in · ReaderOps" };

/**
 * /app/sign-in (#83): distributors sign in with their phone number and PIN (D-01). In the
 * (auth) group, outside the distributor layout, so the distributor guard (#89) can send
 * signed-out people here without redirecting in a loop.
 */
export default function DistributorSignInPage() {
  return (
    <main
      id="main"
      className="mx-auto flex w-full max-w-md flex-1 flex-col justify-center gap-6 px-gutter py-section"
    >
      <div className="flex items-center gap-3">
        <BrandMark size={40} />
        <div className="flex flex-col">
          <h1 className="text-title font-semibold">Sign in</h1>
          <p className="text-label text-ink-muted">ReaderOps distributor</p>
        </div>
      </div>
      {/* useSearchParams (?next=) needs a Suspense boundary so the rest prerenders. */}
      <Suspense>
        <DistributorSignInForm />
      </Suspense>
    </main>
  );
}
