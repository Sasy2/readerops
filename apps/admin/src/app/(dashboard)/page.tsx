import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { AdminAttention } from "./AdminAttention";

export const metadata: Metadata = { title: "Admin · ReaderOps" };

/**
 * /admin: what needs an admin's attention across the programme, each item opening the section
 * where it is handled. Admins manage the programme; they never screen. Every count is from the
 * server (#234); quality flags (#56), payouts due (#52) and the week's usage (#54) join once
 * their endpoints exist.
 */
export default function AdminHomePage() {
  return (
    <>
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-title font-semibold">Dashboard</h1>
        <div className="sm:w-56">
          <ButtonLink href="/distributors" variant="tinted">
            View all distributors
          </ButtonLink>
        </div>
      </div>

      <section
        aria-labelledby="attention-heading"
        className="flex flex-col gap-3"
      >
        <h2 id="attention-heading" className="text-heading font-semibold">
          Needs attention
        </h2>
        <AdminAttention />
      </section>
    </>
  );
}
