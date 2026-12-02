import type { Metadata } from "next";
import { ButtonLink } from "@/components/ui/ButtonLink";

export const metadata: Metadata = { title: "Admin · ReaderOps" };

/** /admin: placeholder admin dashboard until the dashboard shell lands (#87). */
export default function AdminHomePage() {
  return (
    <>
      <h1 className="text-title font-semibold">Admin dashboard</h1>
      <p className="text-ink-muted">
        Distributors, stock, referrals, payouts and analytics will appear here.
      </p>
      <div className="max-w-xs">
        <ButtonLink href="/app" variant="tinted">
          Go to distributor app
        </ButtonLink>
      </div>
    </>
  );
}
