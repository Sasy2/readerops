"use client";

import {
  createContext,
  useCallback,
  useContext,
  useRef,
  useState,
  type ReactNode,
} from "react";
import { AlertIcon, CheckIcon, InfoIcon } from "./icons";

type Tone = "success" | "info" | "warning" | "danger";

type Toast = { id: number; message: string; tone: Tone };

const TONES: Record<Tone, { className: string; Icon: typeof CheckIcon }> = {
  success: {
    className: "border-success bg-success-tint text-success",
    Icon: CheckIcon,
  },
  info: { className: "border-info bg-info-tint text-info", Icon: InfoIcon },
  warning: {
    className: "border-warning bg-warning-tint text-warning",
    Icon: AlertIcon,
  },
  // Failed requests (#65): use useApiErrorToast rather than calling this tone directly.
  danger: {
    className: "border-danger bg-danger-tint text-danger",
    Icon: AlertIcon,
  },
};

/** Long enough for a slow reader to finish a short sentence. */
const VISIBLE_MS = 6000;

const ToastContext = createContext<
  ((message: string, tone?: Tone) => void) | null
>(null);

/**
 * Hosts toasts for everything inside it. Toasts are for short confirmations that need no
 * decision ("Customer saved", "Synced"). Anything the user must act on needs a dialog instead.
 *
 * The live region is always in the page so screen readers announce each new toast.
 * Toasts appear at the top because the main actions sit at the bottom of the screen.
 */
export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<Toast[]>([]);
  const nextId = useRef(0);

  const dismiss = useCallback((id: number) => {
    setToasts((current) => current.filter((toast) => toast.id !== id));
  }, []);

  const show = useCallback(
    (message: string, tone: Tone = "success") => {
      const id = nextId.current++;
      setToasts((current) => [...current, { id, message, tone }]);
      setTimeout(() => dismiss(id), VISIBLE_MS);
    },
    [dismiss],
  );

  return (
    <ToastContext.Provider value={show}>
      {children}
      <div
        role="status"
        aria-live="polite"
        className="pointer-events-none fixed inset-x-0 top-0 z-50 flex flex-col items-center gap-2 px-3 pt-[calc(env(safe-area-inset-top)+12px)]"
      >
        {toasts.map(({ id, message, tone }) => {
          const { className, Icon } = TONES[tone];
          return (
            <button
              key={id}
              type="button"
              onClick={() => dismiss(id)}
              className={`pointer-events-auto flex min-h-touch w-full max-w-lg items-center gap-3 rounded-card border-2 px-4 py-3 text-left text-body font-semibold shadow-elevated ${className}`}
            >
              <Icon className="size-6 shrink-0" />
              <span>{message}</span>
            </button>
          );
        })}
      </div>
    </ToastContext.Provider>
  );
}

/** Returns `showToast(message, tone?)`. Must be used inside `ToastProvider`. */
export function useToast() {
  const show = useContext(ToastContext);
  if (!show) throw new Error("useToast must be used inside ToastProvider");
  return show;
}
