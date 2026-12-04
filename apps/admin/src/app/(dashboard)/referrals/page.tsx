import type { Metadata } from "next";
import { ReferralsBoard } from "./ReferralsBoard";

export const metadata: Metadata = { title: "Referrals · ReaderOps" };

/**
 * /referrals (#101, A-45 to A-47): every customer referred to eye care, longest waiting first,
 * so each one is followed up: assign someone, then close it with how it ended.
 */
export default function ReferralsPage() {
  return (
    <>
      <div className="flex flex-col gap-1">
        <h1 className="text-title font-semibold">Referrals</h1>
        <p className="max-w-reading text-ink-muted">
          Customers the screening sent to an eye care professional. Make sure
          someone checks that each one went.
        </p>
      </div>
      <ReferralsBoard />
    </>
  );
}
