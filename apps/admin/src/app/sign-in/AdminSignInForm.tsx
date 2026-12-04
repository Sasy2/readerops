"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { useEffect, useRef, useState, type FormEvent } from "react";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { TopModal } from "@readerops/ui/TopModal";
import { Turnstile } from "@readerops/ui/Turnstile";
import { turnstileSiteKey } from "@readerops/core/env";
import {
  safeAdminNext,
  validateAdminSignIn,
  type SignInFieldErrors,
} from "@/lib/adminSignIn";
import {
  signInAdmin,
  SignInError,
  type SignInFailure,
} from "@readerops/core/auth";
import { checkRoleAccess } from "@readerops/core/roleAccess";

/** What each failure tells the admin, in plain words. Shown in TopModal (AGENTS.md). */
const FAILURES: Record<
  SignInFailure | "unknown" | "captcha_waiting",
  { title: string; message: string }
> = {
  wrong_credentials: {
    title: "Wrong email or password",
    message: "Check them and try again.",
  },
  deactivated: {
    title: "Your account is turned off",
    message: "Ask another admin to turn it back on.",
  },
  // X-11: Supabase limits sign-in attempts (docs/auth.md > Not in scope, #16).
  too_many_attempts: {
    title: "Too many tries",
    message: "Wait a few minutes, then try again.",
  },
  network_error: {
    title: "Cannot connect",
    message: "Check your internet, then try again.",
  },
  invalid_phone: { title: "Something went wrong", message: "Try again." },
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
 * Admin email + password sign-in (#82). Field mistakes show next to the field; failures from
 * Supabase show in TopModal. On success it returns the admin to the page the guard (#86)
 * sent along in `?next=`, if that is a safe admin page.
 * No second-factor step yet: MFA is off and out of scope for now (docs/auth.md, A-54).
 */
export function AdminSignInForm() {
  const router = useRouter();
  const next = safeAdminNext(useSearchParams().get("next"));

  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<SignInFieldErrors>({});
  const [submitting, setSubmitting] = useState(false);
  // #151: CAPTCHA only when a site key is set (it must be wherever Supabase has it on).
  const siteKey = turnstileSiteKey();
  const [captchaToken, setCaptchaToken] = useState<string | null>(null);
  const [captchaReset, setCaptchaReset] = useState(0);
  const [failure, setFailure] = useState<
    SignInFailure | "unknown" | "captcha_waiting" | null
  >(null);
  const emailField = useRef<HTMLInputElement>(null);
  const passwordField = useRef<HTMLInputElement>(null);

  // An admin who is already signed in has nothing to do here.
  useEffect(() => {
    void checkRoleAccess("admin").then((access) => {
      if (access.status === "allowed") router.replace(next);
    });
  }, [next, router]);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) return;

    const errors = validateAdminSignIn(email, password);
    setFieldErrors(errors);
    if (errors.email) return emailField.current?.focus();
    if (errors.password) return passwordField.current?.focus();

    if (siteKey && !captchaToken) return setFailure("captcha_waiting");

    setSubmitting(true);
    try {
      await signInAdmin(email, password, captchaToken ?? undefined);
      router.replace(next);
    } catch (error) {
      setFailure(error instanceof SignInError ? error.reason : "unknown");
      // Each CAPTCHA token works once (#151): get a new one for the next try.
      setCaptchaReset((n) => n + 1);
      setSubmitting(false);
    }
  }

  return (
    <>
      <form
        noValidate
        onSubmit={submit}
        className="flex flex-col gap-5 rounded-card border border-border bg-surface p-5 shadow-card"
      >
        <Input
          ref={emailField}
          label="Email address"
          type="email"
          name="email"
          autoComplete="username"
          inputMode="email"
          autoCapitalize="none"
          spellCheck={false}
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          error={fieldErrors.email}
        />
        <div className="flex flex-col gap-1">
          <Input
            ref={passwordField}
            label="Password"
            type={showPassword ? "text" : "password"}
            name="password"
            autoComplete="current-password"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            error={fieldErrors.password}
          />
          <label className="flex min-h-touch cursor-pointer items-center gap-3 text-label text-ink-muted">
            <input
              type="checkbox"
              checked={showPassword}
              onChange={(event) => setShowPassword(event.target.checked)}
              className="size-5 accent-accent"
            />
            Show password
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
