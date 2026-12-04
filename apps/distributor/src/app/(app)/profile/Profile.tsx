"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { ApiDataError } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { Group, Row } from "@readerops/ui/Group";
import { LoadingState } from "@readerops/ui/StateMessage";
import {
  AlertIcon,
  BoxIcon,
  CheckIcon,
  ChevronRightIcon,
  SignOutIcon,
  WalletIcon,
} from "@readerops/ui/icons";
import { getSession, getUser, signOut, type Me } from "@readerops/core/auth";
import { formatGhanaPhone, phoneFromLoginEmail } from "@readerops/core/phone";
import { DISTRIBUTOR_SIGN_IN_PATH } from "@/lib/distributorSignIn";
import { initials } from "@/lib/customer";

type Loaded = { me: Me; phone: string | null };

/**
 * GET /api/me (cached by the auth module, so this opens straight away after the guard's check).
 * The phone is not in /api/me (X-14): it is read from this phone's own login name instead.
 */
export function Profile() {
  const router = useRouter();
  const [loaded, setLoaded] = useState<Loaded | null>(null);
  const [error, setError] = useState<unknown>(null);
  const [signingOut, setSigningOut] = useState(false);
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    let current = true;
    Promise.all([getUser(), getSession()])
      .then(([me, session]) => {
        if (!current) return;
        if (!me) return router.replace(DISTRIBUTOR_SIGN_IN_PATH);
        setLoaded({ me, phone: phoneFromLoginEmail(session?.user.email) });
      })
      .catch((failure: unknown) => current && setError(failure));
    return () => {
      current = false;
    };
  }, [attempt, router]);

  function retry() {
    setError(null);
    setAttempt((count) => count + 1);
  }

  async function signOutAndLeave() {
    setSigningOut(true);
    await signOut();
    router.replace(DISTRIBUTOR_SIGN_IN_PATH);
  }

  if (error) {
    return (
      <ApiDataError
        title="Could not load your profile"
        error={error}
        onRetry={retry}
      />
    );
  }
  if (!loaded) return <LoadingState />;

  const { me, phone } = loaded;
  return (
    <>
      <section
        aria-labelledby="profile-name"
        className="flex items-center gap-4 rounded-sheet border border-border bg-surface px-gutter py-5 shadow-card"
      >
        <div
          aria-hidden="true"
          className="flex size-16 shrink-0 items-center justify-center rounded-pill bg-accent text-title font-semibold text-surface"
        >
          {initials(me.full_name)}
        </div>
        <div className="flex min-w-0 flex-col">
          <h2
            id="profile-name"
            className="text-title font-semibold break-words"
          >
            {me.full_name}
          </h2>
          {phone && (
            <p className="text-ink-muted tabular-nums">
              {formatGhanaPhone(phone)}
            </p>
          )}
          <p className="text-label text-ink-muted">Distributor</p>
        </div>
      </section>

      <ScreeningClearance canScreen={me.can_screen === true} />

      <Group header="Your money">
        <Link
          href="/credit"
          className="flex min-h-touch items-center gap-3 px-4 py-2.5 hover:bg-surface-hover"
        >
          <BoxIcon className="size-6 shrink-0 text-accent" />
          <span className="flex-1 font-semibold">What you owe for stock</span>
          <ChevronRightIcon className="size-5 shrink-0 text-ink-muted" />
        </Link>
        <Link
          href="/earnings"
          className="flex min-h-touch items-center gap-3 px-4 py-2.5 hover:bg-surface-hover"
        >
          <WalletIcon className="size-6 shrink-0 text-accent" />
          <span className="flex-1 font-semibold">Earnings</span>
          <ChevronRightIcon className="size-5 shrink-0 text-ink-muted" />
        </Link>
      </Group>

      <Group header="Where you work" footer="Ask Eyecon to change these.">
        <Detail label="Region" value={me.region} />
        <Detail label="Community" value={me.community} />
      </Group>

      <Button
        variant="tinted"
        icon={<SignOutIcon />}
        loading={signingOut}
        onClick={signOutAndLeave}
      >
        Sign out
      </Button>
    </>
  );
}

/** A-04: no screening until an admin has recorded the distributor's training. */
function ScreeningClearance({ canScreen }: { canScreen: boolean }) {
  return canScreen ? (
    <p className="flex items-center gap-3 rounded-card bg-success-tint px-gutter py-3 font-semibold text-success">
      <CheckIcon className="size-6 shrink-0" />
      Trained to do near vision screenings
    </p>
  ) : (
    <div className="flex items-start gap-3 rounded-card bg-warning-tint px-gutter py-3 text-warning">
      <AlertIcon className="mt-0.5 size-6 shrink-0" />
      <div className="flex flex-col gap-0.5">
        <p className="font-semibold">Not cleared to screen yet</p>
        <p className="text-label">
          Eyecon records your training first. Then you can screen customers.
        </p>
      </div>
    </div>
  );
}

function Detail({
  label,
  value,
}: {
  label: string;
  value: string | null | undefined;
}) {
  return (
    <Row className="justify-between">
      <span className="text-ink-muted">{label}</span>
      <span
        className={`text-right ${value ? "font-semibold" : "text-ink-muted"}`}
      >
        {value || "Not set yet"}
      </span>
    </Row>
  );
}
