import type { Metadata } from "next";
import { BackLink } from "@/components/admin/BackLink";
import { RegisterDistributor } from "./RegisterDistributor";

export const metadata: Metadata = {
  title: "Register a distributor · ReaderOps",
};

/**
 * /distributors/new (#92, A-02): register a distributor, which creates their phone + PIN login.
 * The admin hands the PIN over in person; it is never sent by SMS.
 */
export default function RegisterDistributorPage() {
  return (
    <div className="flex w-full max-w-reading flex-col gap-section">
      <BackLink href="/distributors">All distributors</BackLink>
      <div className="flex flex-col gap-1">
        <h1 className="text-title font-semibold">Register a distributor</h1>
        <p className="text-ink-muted">
          They sign in to the distributor app with this phone number and PIN.
        </p>
      </div>
      <RegisterDistributor />
    </div>
  );
}
