"use client";

import { usePathname, useRouter } from "next/navigation";
import { useCallback, useEffect, useState, type ReactNode } from "react";
import { AppHeader } from "@readerops/ui/AppHeader";
import { Button } from "@readerops/ui/Button";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import {
  ErrorState,
  LoadingState,
  OfflineState,
} from "@readerops/ui/StateMessage";
import { onChange, signOut } from "@readerops/core/auth";
import { distributorAppUrl } from "@readerops/core/env";
import { checkRoleAccess, type RoleAccess } from "@readerops/core/roleAccess";
import { ADMIN_SIGN_IN_PATH, AdminShell } from "./AdminShell";

/**
 * Shows admin pages only to signed-in, active admins (#86). Everyone else sees why, in plain
 * words, and what to do next. It re-checks whenever the session changes (e.g. sign-out in
 * another tab). Screens only: the API checks the role on every admin request.
 *
 * Only an allowed admin gets the admin frame and menu (#87); every other state shows in a
 * plain header, so a distributor never sees the admin menu.
 */
export function AdminGuard({ children }: { children: ReactNode }) {
  const router = useRouter();
  const pathname = usePathname();
  const [access, setAccess] = useState<RoleAccess | null>(null);

  const check = useCallback(() => {
    void checkRoleAccess("admin").then(setAccess);
  }, []);

  // onChange reports the current session straight away, then every change after it.
  useEffect(() => onChange(check), [check]);

  useEffect(() => {
    if (access?.status !== "signed_out") return;
    // After sign-in, #82 sends the admin back to the page they asked for.
    router.replace(
      `${ADMIN_SIGN_IN_PATH}?next=${encodeURIComponent(pathname)}`,
    );
  }, [access, pathname, router]);

  if (access?.status === "allowed") {
    return <AdminShell user={access.user}>{children}</AdminShell>;
  }

  async function signOutAndLeave() {
    await signOut();
    router.replace(ADMIN_SIGN_IN_PATH);
  }

  function retry() {
    setAccess(null);
    check();
  }

  return (
    <>
      <AppHeader area="Admin" widthClassName="max-w-shell" />
      <main
        id="main"
        className="mx-auto flex w-full max-w-shell flex-1 flex-col gap-section px-gutter py-section"
      >
        <AccessMessage
          access={access}
          onSignOut={signOutAndLeave}
          onRetry={retry}
        />
      </main>
    </>
  );
}

function AccessMessage({
  access,
  onSignOut,
  onRetry,
}: {
  access: RoleAccess | null;
  onSignOut: () => void;
  onRetry: () => void;
}) {
  switch (access?.status) {
    case "wrong_role":
      // 403. A distributor may land here from an old link, so show them the way back.
      return (
        <ErrorState
          title="This page is for admins"
          message="Your account cannot open admin pages."
          action={
            access.user.role === "distributor" ? (
              <ButtonLink href={distributorAppUrl()}>
                Go to the distributor app
              </ButtonLink>
            ) : (
              <Button variant="tinted" onClick={onSignOut}>
                Sign out
              </Button>
            )
          }
        />
      );

    case "deactivated":
      return (
        <ErrorState
          title="Your account is turned off"
          message="Ask your programme admin to turn it back on."
          action={
            <Button variant="tinted" onClick={onSignOut}>
              Sign out
            </Button>
          }
        />
      );

    case "offline":
      // Admin pages work online only (docs/architecture.md). The phone may be online with
      // the server down, so the title does not blame the internet (same as the banner).
      return (
        <OfflineState
          title="Cannot connect"
          message="Admin pages need a connection to the server. Check your internet, then try again."
          action={<Button onClick={onRetry}>Try again</Button>}
        />
      );

    case "error":
      return (
        <ErrorState action={<Button onClick={onRetry}>Try again</Button>} />
      );

    default:
      // Still checking, or on the way to sign-in: never flash admin content.
      return <LoadingState />;
  }
}
