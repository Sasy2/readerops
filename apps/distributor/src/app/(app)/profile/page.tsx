import type { Metadata } from "next";
import { Profile } from "./Profile";
import { PageTitle } from "@/components/PageTitle";

export const metadata: Metadata = { title: "Profile · ReaderOps" };

/**
 * /profile (bottom navigation): who is signed in on this phone, whether they may screen, their
 * what they owe for stock, where they work, and sign out.
 */
export default function ProfilePage() {
  return (
    <>
      <PageTitle
        title="Profile"
        subtitle="Your details, your money and signing out."
      />
      <Profile />
    </>
  );
}
