import type { Metadata } from "next";
import { Suspense } from "react";
import { BrandMark } from "@readerops/ui/BrandMark";
import { AdminSignInForm } from "./AdminSignInForm";

export const metadata: Metadata = { title: "Admin sign-in · ReaderOps" };

/**
 * /sign-in (#82): where the admin guard (#86) sends signed-out people. Outside the (dashboard)
 * group, outside the admin layout, so the guard never redirects here in a loop.
 */
export default function AdminSignInPage() {
  return (
    <main
      id="main"
      className="mx-auto flex w-full max-w-md flex-1 flex-col justify-center gap-6 px-gutter py-section"
    >
      <div className="flex items-center gap-3">
        <BrandMark size={40} />
        <div className="flex flex-col">
          <h1 className="text-title font-semibold">Admin sign-in</h1>
          <p className="text-label text-ink-muted">ReaderOps</p>
        </div>
      </div>
      {/* useSearchParams (?next=) needs a Suspense boundary so the rest prerenders. */}
      <Suspense>
        <AdminSignInForm />
      </Suspense>
    </main>
  );
}
