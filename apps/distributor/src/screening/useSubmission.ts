"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { ApiError, apiRequest } from "@readerops/core/api";
import { apiErrorMessage } from "@readerops/core/apiErrorMessage";
import { listScreenings, saveScreening } from "./records";
import { canSend, screeningBody } from "./submission";
import type {
  Outcome,
  OutcomeReason,
  ScreeningRecord,
  ScreeningResult,
} from "./types";

/** Where sending the screening is. Every state keeps the screening saved on the phone (S-70). */
export type Submission =
  | { kind: "sending" }
  | { kind: "sent"; result: ScreeningResult }
  /** Typed in offline: the server has no customer to attach it to until offline sync (#107). */
  | { kind: "no_customer" }
  | { kind: "offline" }
  | { kind: "failed"; message: string };

/** ScreeningResource, the fields the phone uses. */
type StoredScreening = {
  outcome: Outcome | null;
  outcome_reason: OutcomeReason | null;
};

/**
 * Saves the finished screening on the phone, then sends it with
 * POST /api/distributor/screenings (S-93) and keeps the server's outcome (S-105). Sending again
 * is safe: the idempotency key returns the screening already stored (S-106), so React running
 * the effect twice, or "Send again", never stores it twice. Queueing to send later is #107.
 */
export function useSubmission(record: ScreeningRecord) {
  const [submission, setSubmission] = useState<Submission>({ kind: "sending" });
  const [saved, setSaved] = useState<ScreeningRecord[]>([]);
  const started = useRef(false);

  const send = useCallback(async () => {
    await saveScreening(record);
    setSaved(await listScreenings());
    if (!canSend(record)) {
      setSubmission({ kind: "no_customer" });
      return;
    }

    setSubmission({ kind: "sending" });
    try {
      const { data } = await apiRequest<{ data: StoredScreening }>(
        "/api/distributor/screenings",
        { method: "POST", body: screeningBody(record) },
      );
      if (!data.outcome || !data.outcome_reason) {
        throw new Error("The server stored the screening without an outcome.");
      }
      const result = { outcome: data.outcome, reason: data.outcome_reason };
      await saveScreening({ ...record, serverResult: result });
      setSubmission({ kind: "sent", result });
    } catch (error) {
      setSubmission(
        error instanceof ApiError && error.code === "network_error"
          ? { kind: "offline" }
          : { kind: "failed", message: apiErrorMessage(error) },
      );
    }
  }, [record]);

  useEffect(() => {
    if (started.current) return;
    started.current = true;
    void send();
  }, [send]);

  return { submission, saved, retry: send };
}
