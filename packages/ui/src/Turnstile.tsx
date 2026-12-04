"use client";

import { useEffect, useRef, useState } from "react";
import { Button } from "./Button";

/** The parts of Cloudflare's Turnstile API we use (https://developers.cloudflare.com/turnstile/). */
type TurnstileApi = {
  render: (
    container: HTMLElement,
    options: {
      sitekey: string;
      callback: (token: string) => void;
      "error-callback": () => void;
      "expired-callback": () => void;
      appearance: "interaction-only";
      size: "flexible";
      theme: "light";
    },
  ) => string;
  reset: (widgetId: string) => void;
  remove: (widgetId: string) => void;
};

declare global {
  interface Window {
    turnstile?: TurnstileApi;
  }
}

const SCRIPT_URL =
  "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit";

let scriptLoading: Promise<TurnstileApi> | null = null;

/** Loads Cloudflare's script once per page, only on screens that need it (X-18). */
function loadTurnstile(): Promise<TurnstileApi> {
  if (window.turnstile) return Promise.resolve(window.turnstile);
  scriptLoading ??= new Promise((resolve, reject) => {
    const script = document.createElement("script");
    script.src = SCRIPT_URL;
    script.async = true;
    script.onload = () =>
      window.turnstile
        ? resolve(window.turnstile)
        : reject(new Error("no api"));
    script.onerror = () => {
      scriptLoading = null; // allow "Try again" to load it afresh
      reject(new Error("script failed"));
    };
    document.head.append(script);
  });
  return scriptLoading;
}

type Status = "loading" | "ready" | "failed";

/**
 * Cloudflare Turnstile CAPTCHA for the sign-in screens (#151). "Interaction only": most people
 * never see a puzzle, which suits older users. Reports a token through `onToken` (null when
 * there is none, or it expired). Each token works once, so change `resetKey` after every failed
 * sign-in to get a new one.
 */
export function Turnstile({
  siteKey,
  onToken,
  resetKey,
}: {
  siteKey: string;
  onToken: (token: string | null) => void;
  /** Change it (e.g. a counter) to clear the used token and run the check again. */
  resetKey: number;
}) {
  const container = useRef<HTMLDivElement>(null);
  const widgetId = useRef<string | null>(null);
  const onTokenRef = useRef(onToken);
  const [status, setStatus] = useState<Status>("loading");
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    onTokenRef.current = onToken;
  }, [onToken]);

  // Render the widget (again on "Try again"), and remove it when the screen goes away.
  useEffect(() => {
    let cancelled = false;
    loadTurnstile()
      .then((turnstile) => {
        if (cancelled || !container.current) return;
        widgetId.current = turnstile.render(container.current, {
          sitekey: siteKey,
          callback: (token) => {
            setStatus("ready");
            onTokenRef.current(token);
          },
          "error-callback": () => {
            setStatus("failed");
            onTokenRef.current(null);
          },
          "expired-callback": () => onTokenRef.current(null),
          appearance: "interaction-only",
          size: "flexible",
          theme: "light",
        });
      })
      .catch(() => {
        if (!cancelled) setStatus("failed");
      });

    return () => {
      cancelled = true;
      if (widgetId.current) window.turnstile?.remove(widgetId.current);
      widgetId.current = null;
    };
  }, [siteKey, attempt]);

  // A used or refused token cannot be sent again: ask Turnstile for a new one.
  useEffect(() => {
    if (resetKey === 0 || !widgetId.current) return;
    onTokenRef.current(null);
    window.turnstile?.reset(widgetId.current);
  }, [resetKey]);

  function retry() {
    setStatus("loading");
    setAttempt((n) => n + 1);
  }

  return (
    <div className="flex flex-col gap-2" aria-live="polite">
      <div ref={container} />
      {status === "loading" && (
        <p className="text-label text-ink-muted">Checking this device…</p>
      )}
      {status === "failed" && (
        <div className="flex flex-col gap-2">
          <p className="text-label text-danger">
            The security check did not load. Check your internet, then try
            again.
          </p>
          <Button variant="tinted" onClick={retry}>
            Try again
          </Button>
        </div>
      )}
    </div>
  );
}
