import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { AdminOverview } from "./AdminOverview";
import { Greeting } from "./Greeting";

export const metadata: Metadata = { title: "Admin · ReaderOps" };

/**
 * /admin: a greeting, the two things admins start most often, then what needs attention across
 * the programme, each figure opening the section where it is handled. Admins manage the
 * programme; they never screen. Every figure is from the server (#234); quality flags (#56),
 * payouts due (#52) and the week's usage (#54) join once their endpoints exist.
 */
export default function AdminHomePage() {
  return (
    <>
      <div className="flex flex-col gap-5 pt-2 md:flex-row md:items-end md:justify-between">
        <Greeting />
        <div className="flex flex-col gap-2 sm:flex-row md:shrink-0">
          <ButtonLink
            href="/distributors/new"
            variant="inverse"
            className="sm:w-auto"
          >
            Register distributor
          </ButtonLink>
          <ButtonLink
            href="/stock/allocate"
            variant="primary"
            className="sm:w-auto"
          >
            Allocate stock
          </ButtonLink>
        </div>
      </div>
      <AdminOverview />
    </>
  );
}
