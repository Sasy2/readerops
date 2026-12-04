/** Admin accounts (#103, A-52, A-53): AdminResource from GET /api/admin/admins. */

import type { BadgeTone } from "@readerops/ui/Badge";

export type Admin = {
  id: string;
  full_name: string;
  /** Null only if their Supabase login is gone. */
  email: string | null;
  role: "admin";
  /** `invited` until they first sign in through the invite link. */
  status: "invited" | "active";
  /** The signed-in admin, who cannot remove themselves. */
  is_me: boolean;
};

export function adminStatus(admin: Admin): { label: string; tone: BadgeTone } {
  return admin.status === "invited"
    ? { label: "Invited", tone: "info" }
    : { label: "Active", tone: "success" };
}
