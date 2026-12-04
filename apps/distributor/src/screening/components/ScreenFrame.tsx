import { createContext, useContext, type ReactNode } from "react";
import { CloseIcon } from "@readerops/ui/icons";

/** Who is holding the phone on this screen. The background says it before any words do. */
export type Holder = "distributor" | "customer" | "handover";

const FRAME: Record<Holder, string> = {
  distributor: "bg-canvas text-ink", // iOS grouped background with white cards
  customer: "bg-surface text-ink", // plain white, like the test area
  handover: "bg-accent text-surface", // full-screen accent: pass the phone
};

const HOLDER_LABEL: Record<Holder, string> = {
  distributor: "Distributor",
  customer: "Customer",
  handover: "Pass the phone",
};

/**
 * Asks to stop the screening (ScreeningFlow provides it). Null outside the flow, so the frame
 * shows no Stop button there.
 */
export const StopScreeningContext = createContext<(() => void) | null>(null);

/**
 * Layout for every screening screen, shaped like an iOS navigation bar with a large title:
 * step indicator on top (S-17), content in the middle, actions pinned to the bottom where
 * thumbs reach them. Stop sits in the top corner, away from the actions, on the distributor's
 * and handover screens only: the customer never sees a way to end the screening.
 */
export function ScreenFrame({
  holder,
  step,
  totalSteps,
  title,
  subtitle,
  children,
  bleed,
  actions,
}: {
  holder: Holder;
  /** Omit on screens outside the numbered flow (e.g. the summary). */
  step?: number;
  totalSteps?: number;
  title: string;
  subtitle?: string;
  children?: ReactNode;
  /** Full-width content with no side padding, e.g. the calibration outline that must touch the screen edge. */
  bleed?: ReactNode;
  actions?: ReactNode;
}) {
  const handover = holder === "handover";
  const requestStop = useContext(StopScreeningContext);
  const canStop =
    requestStop !== null && step !== undefined && holder !== "customer";
  return (
    <main
      className={`flex min-h-dvh flex-col pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)] ${FRAME[holder]}`}
    >
      <header className="mx-auto flex min-h-touch w-full max-w-lg items-center justify-between gap-2 px-4 text-label">
        <div className="flex items-center gap-1">
          {canStop && (
            <button
              type="button"
              onClick={requestStop}
              className={`-ml-2 flex min-h-touch items-center gap-1 rounded-control px-2 font-semibold ${
                handover
                  ? "text-surface hover:bg-surface/15"
                  : "text-accent hover:bg-accent-tint"
              }`}
            >
              <CloseIcon className="size-5" />
              Stop
            </button>
          )}
          <span className={handover ? "text-surface/85" : "text-ink-muted"}>
            {step ? `Step ${step} of ${totalSteps}` : "Near vision screening"}
          </span>
        </div>
        <span
          className={`rounded-pill px-3 py-1 text-caption font-semibold ${handover ? "bg-surface/20 text-surface" : "bg-accent-tint text-accent"}`}
        >
          {HOLDER_LABEL[holder]}
        </span>
      </header>

      <div
        className={`mx-auto flex w-full max-w-lg flex-1 flex-col gap-6 px-4 pt-2 pb-6 ${handover ? "justify-center" : ""}`}
      >
        <div className="flex flex-col gap-1">
          <h1 className="text-display font-bold tracking-tight">{title}</h1>
          {subtitle && (
            <p className={handover ? "text-surface/85" : "text-ink-muted"}>
              {subtitle}
            </p>
          )}
        </div>
        {children}
      </div>

      {bleed}

      {actions && (
        <footer className="mx-auto flex w-full max-w-lg flex-col gap-3 px-4 pb-4">
          {actions}
        </footer>
      )}
    </main>
  );
}
