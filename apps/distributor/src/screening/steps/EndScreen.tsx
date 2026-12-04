"use client";

import { useState } from "react";
import { Button } from "@readerops/ui/Button";
import { Group, Row } from "@readerops/ui/Group";
import { TopModal } from "@readerops/ui/TopModal";
import { ScreenFrame } from "../components/ScreenFrame";
import { customerMessage, OUTCOME_TITLE, REASON_TEXT } from "../outcomeText";
import { downloadJson } from "../records";
import { formatPower } from "../scoring";
import { differsFromPhone } from "../submission";
import type { Outcome, ScreeningRecord } from "../types";
import { useSubmission, type Submission } from "../useSubmission";
import { PendingCheck, SayToCustomer } from "./ResultStep";

/**
 * The end of a screening: outcome, reason, power, and one next action (S-74).
 * The screening is saved on the phone (S-70) and sent to the server, whose outcome replaces
 * the phone's "pending check" (S-73, S-105). Saved screenings can still be exported as JSON.
 */
/** Status colours follow the design tokens (#62): BUY success, REFER warning, BLOCKED danger. */
const OUTCOME_COLOUR: Record<Outcome, string> = {
  BUY: "text-success",
  NO_CORRECTION_NEEDED: "text-success",
  REFER: "text-warning",
  INCOMPLETE: "text-warning",
  BLOCKED: "text-danger",
};

const OUTCOME_LABEL: Record<Outcome, string> = {
  BUY: "Fitted",
  REFER: "Refer",
  BLOCKED: "Blocked",
  NO_CORRECTION_NEEDED: "No glasses needed",
  INCOMPLETE: "Incomplete",
};

export function EndScreen({
  record,
  onRestart,
  onHome,
}: {
  record: ScreeningRecord;
  onRestart: () => void;
  /** Leaves the screening for the home screen. */
  onHome: () => void;
}) {
  const { submission, saved, retry } = useSubmission(record);
  const [toldDifferent, setToldDifferent] = useState(false);

  const server = submission.kind === "sent" ? submission.result : null;
  const result = server ?? record.provisional;
  if (!result) return null;
  const different =
    server !== null && !toldDifferent && differsFromPhone(record, server);
  const title =
    result.reason === "walk_away"
      ? "Walk-away recorded"
      : OUTCOME_TITLE[result.outcome];
  const power = record.chosenPower ?? record.recommendedPower;

  return (
    <ScreenFrame
      holder="distributor"
      title={title}
      actions={
        <>
          <Button onClick={onRestart}>Start a new screening</Button>
          {/* The screening is already saved on the phone, so leaving never loses it (S-70). */}
          <Button variant="tinted" onClick={onHome}>
            Back to home
          </Button>
        </>
      }
    >
      <CheckStatus submission={submission} />
      <Group footer={REASON_TEXT[result.reason]}>
        <Row>
          <span>Customer</span>
          <span className="ml-auto text-ink-muted">
            {record.customer.name || "Returning customer"}
          </span>
        </Row>
        <Row>
          <span>Outcome</span>
          <span
            className={`ml-auto font-semibold ${OUTCOME_COLOUR[result.outcome]}`}
          >
            {OUTCOME_LABEL[result.outcome]}
          </span>
        </Row>
        {result.reason === "red_flag" && (
          // S-26: the referral names the question that triggered it.
          <Row>
            <span className="shrink-0">Answered yes to</span>
            <span className="ml-auto text-right text-ink-muted">
              {record.redFlagAnswers.find((a) => a.answer)?.question}
            </span>
          </Row>
        )}
        {power !== null && (
          <Row>
            <span>
              {record.chosenPower !== null ? "Power fitted" : "Power needed"}
            </span>
            <span className="ml-auto text-title font-bold text-accent">
              {formatPower(power)}
            </span>
          </Row>
        )}
      </Group>
      {result.reason !== "walk_away" && (
        <SayToCustomer text={customerMessage(result.outcome)} />
      )}

      {(submission.kind === "offline" || submission.kind === "failed") && (
        <Button variant="tinted" onClick={() => void retry()}>
          Send again
        </Button>
      )}

      <Group header="On this phone">
        <Row>
          <span>
            {saved.length} {saved.length === 1 ? "screening" : "screenings"}{" "}
            saved
          </span>
          <button
            type="button"
            className="ml-auto min-h-11 text-accent disabled:text-ink-subtle"
            onClick={() =>
              downloadJson(
                saved,
                `screenings-${new Date().toISOString().slice(0, 10)}.json`,
              )
            }
            disabled={saved.length === 0}
          >
            Export JSON
          </button>
        </Row>
      </Group>

      {different && server && record.provisional && (
        // S-73: the distributor must know the phone's result was replaced.
        <TopModal
          title="The server's result is different"
          message={`The phone showed "${OUTCOME_LABEL[record.provisional.outcome]}". The server checked the answers and decided "${OUTCOME_LABEL[server.outcome]}". Use the server's result.`}
          onClose={() => setToldDifferent(true)}
        />
      )}
    </ScreenFrame>
  );
}

/** Whether the server has checked the result yet, and why not. */
function CheckStatus({ submission }: { submission: Submission }) {
  if (submission.kind === "sending") return <PendingCheck />;
  if (submission.kind === "sent") {
    return (
      <p className="w-fit rounded-pill bg-success-tint px-3 py-1 text-caption font-semibold text-success">
        Checked by the server
      </p>
    );
  }
  const why = {
    no_customer:
      "Saved on this phone. It is sent once the customer is registered.",
    offline: "Saved on this phone. Not sent: no connection.",
    failed: `Saved on this phone. Not sent: ${submission.kind === "failed" ? submission.message : ""}`,
  }[submission.kind];
  return (
    <div className="flex flex-col gap-1.5">
      <PendingCheck />
      <p className="text-label text-ink-muted">{why}</p>
    </div>
  );
}
