"use client";

import { useRouter, useSearchParams } from "next/navigation";
import {
  useCallback,
  useEffect,
  useEffectEvent,
  useLayoutEffect,
  useRef,
  useState,
  type ComponentType,
} from "react";
import { LoadingState } from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { TopModal } from "@readerops/ui/TopModal";
import { idFromParam } from "@/lib/idParam";
import { downloadProtocol, savedProtocol } from "./activeProtocol";
import { clearCheckpoint, readCheckpoint, saveCheckpoint } from "./checkpoint";
import { StopScreeningContext } from "./components/ScreenFrame";
import { exitFullscreen } from "./device";
import { newRecord, type StepProps } from "./flow";
import { DEFAULT_PROTOCOL, type Protocol } from "./protocol";
import { AftercareStep } from "./steps/AftercareStep";
import { CalibrationStep } from "./steps/CalibrationStep";
import { CustomerStep } from "./steps/CustomerStep";
import { DistanceStep } from "./steps/DistanceStep";
import { EndScreen } from "./steps/EndScreen";
import { FitStep } from "./steps/FitStep";
import { HealthStep } from "./steps/HealthStep";
import { NearStep } from "./steps/NearStep";
import { ResultStep } from "./steps/ResultStep";
import { SetupStep } from "./steps/SetupStep";
import type { Calibration, ScreeningRecord } from "./types";

/**
 * The order of the screening (Test protocol §2). The cheap gates (health history, distance)
 * run before the near test, so a referral never wastes the customer's time.
 */
const STEPS: { name: string; Component: ComponentType<StepProps> }[] = [
  { name: "customer", Component: CustomerStep },
  { name: "calibration", Component: CalibrationStep },
  { name: "setup", Component: SetupStep },
  { name: "health", Component: HealthStep },
  { name: "distance", Component: DistanceStep },
  { name: "near", Component: NearStep },
  { name: "result", Component: ResultStep },
  { name: "fit", Component: FitStep },
  { name: "aftercare", Component: AftercareStep },
];

/**
 * Runs a full near vision screening on the phone. It starts from a customer found or registered
 * on the server, or typed in when that is not possible, and can be stopped from any distributor
 * screen. A reload carries on at the step it was on (see checkpoint.ts). It runs under the
 * server's active protocol (#106, A-13), and the end screen sends the screening for the
 * server's outcome (S-105).
 */
export function ScreeningFlow() {
  // Next.js keeps /test alive, hidden, after the distributor leaves it (cacheComponents uses
  // React's <Activity>), so coming back would show the old run as it was left. A new key
  // throws that run away: after Stop, after the end, or for another customer.
  const [run, setRun] = useState(0);
  const startAfresh = useCallback(() => setRun((count) => count + 1), []);
  const protocol = useActiveProtocol();

  if (!protocol) {
    return (
      <main className="flex min-h-dvh flex-col justify-center bg-canvas">
        <LoadingState title="Opening the screening…" />
      </main>
    );
  }
  return (
    <ScreeningRun key={run} protocol={protocol} onStartAfresh={startAfresh} />
  );
}

/**
 * A-13: the protocol saved on the phone at once, then the server's active one, saved for
 * offline use. A run keeps the protocol it started with, so a download never changes the
 * numbers mid-screening; the next run uses the new one. With nothing saved and no answer
 * from the server (first use offline), the built-in v1.0.0 defaults, the same values the
 * server was seeded with.
 */
function useActiveProtocol(): Protocol | null {
  const [protocol, setProtocol] = useState<Protocol | null>(() =>
    typeof window === "undefined" ? null : savedProtocol(),
  );
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    const controller = new AbortController();
    downloadProtocol(controller.signal)
      .then(setProtocol)
      .catch(() => {
        if (!controller.signal.aborted) setFailed(true);
      });
    return () => controller.abort();
  }, []);

  return protocol ?? (failed ? DEFAULT_PROTOCOL : null);
}

/** One screening, from choosing the customer to the end screen. */
function ScreeningRun({
  protocol: latestProtocol,
  onStartAfresh,
}: {
  protocol: Protocol;
  onStartAfresh: () => void;
}) {
  const [protocol] = useState(latestProtocol);
  const customerId = idFromParam(useSearchParams().get("customer"));
  // Read once, on the phone: /test renders in the browser only (see its Suspense boundary).
  const [resumed] = useState(() => readCheckpoint(customerId, STEPS.length));
  const [stepIndex, setStepIndex] = useState(resumed?.stepIndex ?? 0);
  const [record, setRecord] = useState<ScreeningRecord>(
    () => resumed?.record ?? newRecord(protocol),
  );
  const [calibration, setCalibration] = useState<Calibration | null>(
    resumed?.calibration ?? null,
  );
  const [ended, setEnded] = useState(false);
  const [confirmingStop, setConfirmingStop] = useState(false);
  const router = useRouter();
  const showToast = useToast();

  // Say so once after a reload, so the distributor knows why they are not at the start. A ref,
  // because effects run again each time the hidden page is shown.
  const toldResumed = useRef(false);
  useEffect(() => {
    if (!resumed || toldResumed.current) return;
    toldResumed.current = true;
    showToast("Carrying on where you left off");
  }, [resumed, showToast]);

  // Opened for another customer while this run was kept hidden: start a new one for them.
  // useLayoutEffect, so the old run never shows. A customer typed in offline has no id.
  const runCustomerId = record.customer.id ?? null;
  useLayoutEffect(() => {
    if ((ended || stepIndex > 0) && customerId !== runCustomerId) {
      onStartAfresh();
    }
  }, [customerId, runCustomerId, ended, stepIndex, onStartAfresh]);

  // Leaving /test hides it: never come back to an open Stop question, or to an ended screening.
  useLayoutEffect(
    () => () => {
      setConfirmingStop(false);
      if (ended) onStartAfresh();
    },
    [ended, onStartAfresh],
  );

  // A checkpoint as each step starts, with what the steps before it recorded.
  const checkpoint = useEffectEvent(() => {
    if (stepIndex > 0) {
      saveCheckpoint({ customerId, stepIndex, record, calibration });
    }
  });
  useEffect(() => checkpoint(), [stepIndex]);

  function leave() {
    clearCheckpoint();
    void exitFullscreen();
    onStartAfresh();
    router.push("/");
  }

  // Nothing is measured on the first screen, so leaving there needs no confirmation.
  const requestStop = () =>
    stepIndex === 0 ? leave() : setConfirmingStop(true);

  // Leave fullscreen for the summary; EndScreen saves the screening, so nothing is left to resume.
  useEffect(() => {
    if (!ended) return;
    clearCheckpoint();
    void exitFullscreen();
  }, [ended]);

  const markStep = (index: number) =>
    setRecord((r) => ({
      ...r,
      stepTimes: {
        ...r.stepTimes,
        [STEPS[index].name]: new Date().toISOString(),
      },
    }));

  const props: StepProps = {
    protocol,
    record,
    calibration,
    setCalibration: (c) => {
      setCalibration(c);
      setRecord((r) => ({ ...r, calibration: c })); // S-09: the calibration travels with the screening
    },
    update: (patch) => setRecord((r) => ({ ...r, ...patch })),
    addSymbols: (runRecords) =>
      setRecord((r) => ({
        ...r,
        symbols: [
          ...r.symbols,
          ...runRecords.map((s, i) => ({
            ...s,
            sequence: r.symbols.length + i + 1,
          })),
        ],
      })),
    next: () => {
      const nextIndex = stepIndex + 1;
      markStep(nextIndex);
      setStepIndex(nextIndex);
    },
    end: (outcome, reason) => {
      setRecord((r) => ({
        ...r,
        endedAt: new Date().toISOString(),
        provisional: { outcome, reason },
      }));
      setEnded(true);
    },
    step: stepIndex + 1,
    totalSteps: STEPS.length,
  };

  if (ended) {
    return (
      <EndScreen
        record={record}
        onRestart={() => {
          // A new screening starts by choosing its customer again.
          router.replace("/test");
          onStartAfresh();
        }}
        onHome={() => {
          router.push("/");
          // Next.js keeps /test alive after leaving it, so the next visit must start afresh.
          onStartAfresh();
        }}
      />
    );
  }

  const { Component } = STEPS[stepIndex];
  return (
    <StopScreeningContext value={requestStop}>
      <Component {...props} />
      {confirmingStop && (
        // Nothing is saved: a screening only counts once it reaches the end (EndScreen saves it).
        <TopModal
          title="Stop this screening?"
          message="What you have done so far is not saved. You can start a new screening any time."
          actionLabel="Stop screening"
          actionVariant="danger"
          cancelLabel="Keep going"
          onAction={leave}
          onClose={() => setConfirmingStop(false)}
        />
      )}
    </StopScreeningContext>
  );
}
