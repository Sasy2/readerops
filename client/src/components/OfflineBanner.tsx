"use client";

import { useSyncExternalStore } from "react";
import { OfflineIcon } from "@/components/ui/icons";
import {
  getConnectivity,
  subscribeToConnectivity,
  type Connectivity,
} from "@/lib/connectivity";

const LEADS: Record<Exclude<Connectivity, "online">, string> = {
  offline: "No internet.",
  // The phone has a network but our requests fail: a used-up bundle or the server is down.
  unreachable: "Cannot connect right now.",
};

/**
 * Amber strip pinned to the top while the app cannot reach the network (#64, D-36). It says
 * what still works, not only that the app is offline (web.dev offline UX guidelines), in
 * body-size text for users with blurry near vision.
 * Never place it on the screening test area, which must stay plain white (S-14).
 */
export function OfflineBanner({
  consequence,
  widthClassName,
}: {
  /** What this role can or cannot do meanwhile, e.g. "You can still do screenings." */
  consequence: string;
  /** Matches the page's content width, so the text lines up with it on wide screens. */
  widthClassName: string;
}) {
  // The server render assumes online; the browser corrects it after hydration.
  const connectivity = useSyncExternalStore(
    subscribeToConnectivity,
    getConnectivity,
    () => "online" as const,
  );

  // The live region stays in the page so screen readers announce the banner when it appears.
  return (
    <div role="status" aria-live="polite" className="sticky top-0 z-40">
      {connectivity !== "online" && (
        <div className="border-b-2 border-warning bg-warning-tint text-warning">
          <p
            className={`mx-auto flex w-full items-start gap-2.5 px-gutter py-2.5 text-body ${widthClassName}`}
          >
            <OfflineIcon className="mt-0.5 size-5 shrink-0" />
            <span>
              <strong className="font-semibold">{LEADS[connectivity]}</strong>{" "}
              {consequence}
            </span>
          </p>
        </div>
      )}
    </div>
  );
}
