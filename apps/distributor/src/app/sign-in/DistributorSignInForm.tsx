"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { useEffect, useRef, useState, type FormEvent } from "react";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { TopModal } from "@readerops/ui/TopModal";
import { Turnstile } from "@readerops/ui/Turnstile";
import { turnstileSiteKey } from "@readerops/core/env";
import {
  signInDistributor,
  SignInError,
  signOut,
  type SignInFailure,
} from "@readerops/core/auth";
import {
  cleanPin,
  safeDistributorNext,
  validateDistributorSignIn,
  type DistributorSignInErrors,
} from "@/lib/distributorSignIn";
import { adminAppUrl } from "@readerops/core/env";
import { checkRoleAccess } from "@readerops/core/roleAccess";

/** What each failure tells the distributor, in plain words. Shown in TopModal (AGENTS.md). */
const FAILURES: Record<
  SignInFailure | "unknown" | "captcha_waiting",
  { title: string; message: string }
> = {
  wrong_credentials: {
    title: "Wrong phone number or PIN",
    message:
      "Check them and try again. If you forgot your PIN, ask Eyecon to reset it.",
  },
  // A-05: an admin turned the account off.
  deactivated: {
    title: "Your account is turned off",
    message: "You cannot sign in. Call Eyecon to turn it back on.",
  },
  // X-11: Supabase limits sign-in attempts (docs/auth.md > Not in scope, #16).
  too_many_attempts: {
    title: "Too many tries",
    message: "Wait a few minutes, then try again.",
  },
  network_error: {
    title: "Cannot connect",
    message:
      "You need the internet to sign in. Check your connection, then try again.",
  },
  invalid_phone: {
    title: "Check your phone number",
    message: "Enter a Ghana phone number like 024 123 4567.",
  },
  // #151: Supabase refused the CAPTCHA token, or none was ready yet.
  captcha_failed: {
    title: "Security check failed",
    message: "Wait for the check to finish, then try again.",
  },
  captcha_waiting: {
    title: "Security check not finished",
    message: "Wait a moment for the check above the button, then tap Sign in.",
  },
  unknown: { title: "Something went wrong", message: "Try again." },
};

/**
 * Distributor phone + PIN sign-in (#83). Both fields open the number keypad on a phone.
 * Field mistakes show next to the field; failures from Supabase show in TopModal.
 * After sign-in the profile is checked: a distributor goes to the `?next=` page the guard (#89)
 * sent along if it is safe, an admin goes to the admin app, and a turned-off profile is signed out.
 */
export function DistributorSignInForm() {
  const router = useRouter();
  const next = safeDistributorNext(useSearchParams().get("next"));

  const [phone, setPhone] = useState("");
  const [pin, setPin] = useState("");
  const [showPin, setShowPin] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<DistributorSignInErrors>({});
  const [submitting, setSubmitting] = useState(false);
  // #151: CAPTCHA only when a site key is set (it must be wherever Supabase has it on).
  const siteKey = turnstileSiteKey();
  const [captchaToken, setCaptchaToken] = useState<string | null>(null);
  const [captchaReset, setCaptchaReset] = useState(0);
  const [failure, setFailure] = useState<
    SignInFailure | "unknown" | "captcha_waiting" | null
  >(null);
  const phoneField = useRef<HTMLInputElement>(null);
  const pinField = useRef<HTMLInputElement>(null);

  // A distributor who is already signed in has nothing to do here.
  useEffect(() => {
    void checkRoleAccess("distributor").then((access) => {
      if (access.status === "allowed") router.replace(next);
    });
  }, [next, router]);

  /** After Supabase accepts the PIN, check the profile before opening the app. */
  async function goToTheirSide() {
    const access = await checkRoleAccess("distributor");
    switch (access.status) {
      case "wrong_role":
        // An admin who signed in here belongs on the admin app, on its own domain (#161).
        if (access.user.role === "admin") {
          return window.location.assign(adminAppUrl());
        }
        return router.replace(next);
      case "deactivated":
        // A-05: the profile is turned off, so do not leave them signed in.
        await signOut();
        setFailure("deactivated");
        setCaptchaReset((n) => n + 1); // the token was used (#151)
        return setSubmitting(false);
      case "signed_out":
        setFailure("unknown");
        return setSubmitting(false);
      default:
        // Allowed, or the API is unreachable: the app works offline (D-36), and the
        // distributor guard (#89) checks again when it can.
        return router.replace(next);
    }
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) return;

    const errors = validateDistributorSignIn(phone, pin);
    setFieldErrors(errors);
    if (errors.phone) return phoneField.current?.focus();
    if (errors.pin) return pinField.current?.focus();

    if (siteKey && !captchaToken) return setFailure("captcha_waiting");

    setSubmitting(true);
    try {
      await signInDistributor(phone, pin, captchaToken ?? undefined);
    } catch (error) {
      setFailure(error instanceof SignInError ? error.reason : "unknown");
      // Each CAPTCHA token works once (#151): get a new one for the next try.
      setCaptchaReset((n) => n + 1);
      return setSubmitting(false);
    }
    await goToTheirSide();
  }

  return (
    <>
      <form
        noValidate
        onSubmit={submit}
        className="flex flex-col gap-5 rounded-card border border-border bg-surface p-5 shadow-card"
      >
        <Input
          ref={phoneField}
          label="Phone number"
          hint="The number Eyecon registered, like 024 123 4567"
          type="tel"
          name="phone"
          // Pairs with the PIN as "current-password" so a password manager can save both.
          autoComplete="username"
          inputMode="tel"
          value={phone}
          onChange={(event) => setPhone(event.target.value)}
          error={fieldErrors.phone}
        />
        <div className="flex flex-col gap-1">
          <Input
            ref={pinField}
            label="PIN"
            hint="6 numbers"
            type={showPin ? "text" : "password"}
            name="pin"
            autoComplete="current-password"
            // Opens the number keypad; cleanPin keeps it to 6 digits whatever is pasted.
            inputMode="numeric"
            pattern="[0-9]*"
            maxLength={6}
            value={pin}
            onChange={(event) => setPin(cleanPin(event.target.value))}
            error={fieldErrors.pin}
          />
          <label className="flex min-h-touch cursor-pointer items-center gap-3 text-label text-ink-muted">
            <input
              type="checkbox"
              checked={showPin}
              onChange={(event) => setShowPin(event.target.checked)}
              className="size-5 accent-accent"
            />
            Show PIN
          </label>
        </div>
        {siteKey && (
          <Turnstile
            siteKey={siteKey}
            onToken={setCaptchaToken}
            resetKey={captchaReset}
          />
        )}
        <Button type="submit" loading={submitting}>
          {submitting ? "Signing in…" : "Sign in"}
        </Button>
      </form>

      {failure && (
        <TopModal {...FAILURES[failure]} onClose={() => setFailure(null)} />
      )}
    </>
  );
}
