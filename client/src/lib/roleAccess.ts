import { ApiError } from "./api";
import { getSession, getUser, type Me } from "./auth";

/**
 * Whether the person on this device may open one side of the app (#86 admin, #89 distributor).
 *
 * This is for the screens only. The real protection is the API: every /api/admin/* and
 * /api/distributor/* request is checked for role and ownership on the server (docs/auth.md),
 * and pages hold no data of their own, so a bypassed guard shows an empty frame.
 */
export type RoleAccess =
  | { status: "allowed"; user: Me }
  | { status: "signed_out" }
  | { status: "wrong_role"; user: Me }
  | { status: "deactivated" } // profile turned off or missing: /api/me answers 403
  | { status: "offline" } // could not reach the server
  | { status: "error" };

export async function checkRoleAccess(
  requiredRole: Me["role"],
): Promise<RoleAccess> {
  // Read from the device first, so a signed-out person is sent to sign-in without a request.
  if (!(await getSession())) return { status: "signed_out" };

  try {
    const user = await getUser();
    if (!user) return { status: "signed_out" };
    if (user.status !== "active") return { status: "deactivated" };
    return user.role === requiredRole
      ? { status: "allowed", user }
      : { status: "wrong_role", user };
  } catch (error) {
    if (!(error instanceof ApiError)) return { status: "error" };
    if (error.code === "unauthenticated") return { status: "signed_out" };
    if (error.code === "forbidden") return { status: "deactivated" };
    if (error.code === "network_error" || error.code === "timeout") {
      return { status: "offline" };
    }
    return { status: "error" };
  }
}
