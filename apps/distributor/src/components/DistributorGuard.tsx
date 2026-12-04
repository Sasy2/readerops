"use client";

import { usePathname, useRouter } from "next/navigation";
import { useCallback, useEffect, useState, type ReactNode } from "react";
import { AppHeader } from "@readerops/ui/AppHeader";
import { Button } from "@readerops/ui/Button";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { ErrorState, LoadingState } from "@readerops/ui/StateMessage";
import { onChange, signOut } from "@readerops/core/auth";
import { adminAppUrl } from "@readerops/core/env";
import {
  DISTRIBUTOR_SIGN_IN_PATH,
  distributorGuardDecision,
} from "@/lib/distributorSignIn";
import { checkRoleAccess, type RoleAccess } from "@readerops/core/roleAccess";
import { DistributorShell } from "./DistributorShell";

/**
 * Shows distributor pages only to signed-in, active distributors (#89). Everyone else
 * sees why, in plain words, and what to do next; signed-out people go to sign-in (#83) and come
 * back to the page they asked for. It re-checks whenever the session changes.
 *
 * Screens only: the API checks the role and ownership on every distributor request. Unlike the
 * admin guard, a distributor signed in on this phone still gets in when the server cannot be
 * reached, because the distributor app works offline (see distributorGuardDecision).
 */
export function DistributorGuard({
  children,
  bare = false,
}: {
  children: ReactNode;
  /**
   * Show the page on its own, without the app frame and navigation: the screening (/test) runs
   * full screen, because the test area must be plain white (S-14).
   */
  bare?: boolean;
}) {
  const router = useRouter();
  const pathname = usePathname();
  const [access, setAccess] = useState<RoleAccess | null>(null);
  const decision = distributorGuardDecision(access);

  const check = useCallback(() => {
    void checkRoleAccess("distributor").then(setAccess);
  }, []);

  // onChange reports the current session straight away, then every change after it.
  useEffect(() => onChange(check), [check]);

  useEffect(() => {
    if (decision !== "sign_in") return;
    // After sign-in, #83 sends the distributor back to the page they asked for, with its query
    // (e.g. /test?customer=42, so the screening carries on with the same customer).
    router.replace(
      `${DISTRIBUTOR_SIGN_IN_PATH}?next=${encodeURIComponent(pathname + window.location.search)}`,
    );
  }, [decision, pathname, router]);

  async function signOutAndLeave() {
    await signOut();
    router.replace(DISTRIBUTOR_SIGN_IN_PATH);
  }

  // Only a signed-in distributor gets the app frame and navigation (#90); every other state
  // shows in a plain header, so nobody sees distributor navigation they cannot use.
  if (decision === "show") {
    // Offline, the guard lets a signed-in distributor in without asking the server who they are.
    const name = access && "user" in access ? access.user.full_name : null;
    return bare ? (
      children
    ) : (
      <DistributorShell name={name}>{children}</DistributorShell>
    );
  }

  return (
    <div className="flex flex-1 flex-col">
      <AppHeader widthClassName="max-w-reading" />
      <main
        id="main"
        className="mx-auto flex w-full max-w-reading flex-1 flex-col gap-section px-gutter py-section"
      >
        {accessMessage()}
      </main>
    </div>
  );

  function accessMessage() {
    switch (decision) {
      case "wrong_role":
        // 403. An admin may land here from an old link, so show them the way back.
        return (
          <ErrorState
            title="This page is for distributors"
            message="Your account cannot open the distributor app."
            action={
              access?.status === "wrong_role" &&
              access.user.role === "admin" ? (
                <ButtonLink href={adminAppUrl()}>
                  Go to the admin dashboard
                </ButtonLink>
              ) : (
                <Button variant="tinted" onClick={signOutAndLeave}>
                  Sign out
                </Button>
              )
            }
          />
        );

      case "deactivated":
        // A-05: an admin turned the account off.
        return (
          <ErrorState
            title="Your account is turned off"
            message="You cannot use the app. Call Eyecon to turn it back on."
            action={
              <Button variant="tinted" onClick={signOutAndLeave}>
                Sign out
              </Button>
            }
          />
        );

      default:
        // Still checking, or on the way to sign-in: never flash distributor content.
        return <LoadingState />;
    }
  }
}
