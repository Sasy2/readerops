import type { Metadata } from "next";
import { BrandMark } from "@/components/BrandMark";
import { EmptyState } from "@/components/ui/StateMessage";

export const metadata: Metadata = { title: "Admin sign-in · ReaderOps" };

/**
 * /admin/sign-in: where the admin guard (#86) sends signed-out people. In the (auth) group,
 * outside the admin layout, so the guard never redirects here in a loop. #82 replaces this
 * placeholder with the email + password form and returns the admin to `?next=` afterwards.
 */
export default function AdminSignInPage() {
  return (
    <main
      id="main"
      className="mx-auto flex w-full max-w-reading flex-1 flex-col justify-center gap-6 px-gutter py-section"
    >
      <div className="flex items-center gap-3">
        <BrandMark size={40} />
        <h1 className="text-title font-semibold">Admin sign-in</h1>
      </div>
      <EmptyState
        title="Coming soon"
        message="The sign-in form is being built (#82)."
      />
    </main>
  );
}
