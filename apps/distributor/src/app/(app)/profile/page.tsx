import type { Metadata } from "next";
import { Profile } from "./Profile";

export const metadata: Metadata = { title: "Profile · ReaderOps" };

/**
 * /profile (bottom navigation): who is signed in on this phone, whether they may screen, their
 * what they owe for stock, where they work, and sign out.
 */
export default function ProfilePage() {
  return (
    <>
      <h1 className="text-title font-semibold">Profile</h1>
      <Profile />
    </>
  );
}
