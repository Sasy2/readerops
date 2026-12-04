import type { Metadata } from "next";
import { Referrals } from "./Referrals";

export const metadata: Metadata = { title: "Referrals · ReaderOps" };

/**
 * /referrals (#111, A-46, A-47): referred customers Eyecon asked this distributor to follow up,
 * opened from the home's "Needs attention".
 */
export default function ReferralsPage() {
  return (
    <>
      <h1 className="text-title font-semibold">Follow up referrals</h1>
      <Referrals />
    </>
  );
}
