"use client";

import { useId, useRef, useState, type FormEvent } from "react";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { EmptyState } from "@readerops/ui/StateMessage";
import { SampleDataNote } from "@readerops/ui/StatTiles";
import { useToast } from "@readerops/ui/Toast";
import { formatGhanaPhone } from "@readerops/core/phone";
import {
  CLOSING_OUTCOMES,
  referralReason,
  type Referral,
} from "@readerops/core/referral";
import {
  EMPTY_FOLLOW_UP,
  sampleMyReferrals,
  validateFollowUp,
  type FollowUpErrors,
  type FollowUpForm,
} from "@/lib/myReferrals";

/**
 * Referred customers to follow up (#111, A-46, A-47): call them, then record how it ended.
 * Recording one takes over the page, one task per screen. Sample data until the server's #42,
 * so a recorded follow-up only leaves this list until the page reloads.
 */
export function Referrals() {
  const showToast = useToast();
  const [referrals, setReferrals] = useState(sampleMyReferrals);
  const [recording, setRecording] = useState<Referral | null>(null);

  function open(referral: Referral | null) {
    setRecording(referral);
    window.scrollTo(0, 0);
  }

  if (recording) {
    return (
      <RecordFollowUp
        referral={recording}
        onCancel={() => open(null)}
        onRecorded={() => {
          // TODO(#42): send the outcome to the server instead of only leaving the list.
          setReferrals((all) => all.filter((r) => r.id !== recording.id));
          showToast("Follow-up recorded");
          open(null);
        }}
      />
    );
  }

  return (
    <section
      aria-label="Customers to follow up"
      className="flex flex-col gap-3"
    >
      {referrals.length === 0 ? (
        <EmptyState
          title="No one to follow up"
          message="When Eyecon asks you to follow up a referred customer, they show here."
        />
      ) : (
        <ul className="flex flex-col gap-3">
          {referrals.map((referral) => (
            <ReferralCard
              key={referral.id}
              referral={referral}
              onRecord={() => open(referral)}
            />
          ))}
        </ul>
      )}
      <SampleDataNote />
    </section>
  );
}

/** Who to call, why they were referred (never a diagnosis, S-75) and how long it has waited. */
function ReferralCard({
  referral,
  onRecord,
}: {
  referral: Referral;
  onRecord: () => void;
}) {
  const { customer, days_open: days } = referral;

  return (
    <li className="flex flex-col gap-4 rounded-card border border-border bg-surface p-gutter shadow-card">
      <div className="flex items-start justify-between gap-3">
        <div className="flex flex-col">
          <h2 className="text-heading font-semibold">
            {customer.name ?? "Customer"}
          </h2>
          <p className="text-label text-ink-muted">
            {referralReason(referral.reason)}
          </p>
        </div>
        <Badge tone="warning">
          {days === 0 ? "Today" : days === 1 ? "1 day" : `${days} days`}
        </Badge>
      </div>
      <div className="flex flex-col gap-3">
        {customer.phone && (
          <a
            href={`tel:${customer.phone}`}
            className="inline-flex min-h-touch w-full items-center justify-center rounded-pill bg-accent px-5 py-2 text-body font-semibold text-surface hover:bg-accent-hover"
          >
            Call {formatGhanaPhone(customer.phone)}
          </a>
        )}
        <Button variant="tinted" onClick={onRecord}>
          Record follow-up
        </Button>
      </div>
    </li>
  );
}

/** A-47: how the follow-up ended, the same three outcomes an admin closes a referral with. */
function RecordFollowUp({
  referral,
  onCancel,
  onRecorded,
}: {
  referral: Referral;
  onCancel: () => void;
  onRecorded: () => void;
}) {
  const [form, setForm] = useState<FollowUpForm>(EMPTY_FOLLOW_UP);
  const [errors, setErrors] = useState<FollowUpErrors>({});
  const firstOption = useRef<HTMLInputElement>(null);
  const errorId = useId();

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const found = validateFollowUp(form);
    setErrors(found);
    if (found.outcome) return firstOption.current?.focus();
    if (found.note) return;
    onRecorded();
  }

  return (
    <form noValidate onSubmit={submit} className="flex flex-col gap-5">
      <div className="flex flex-col gap-1">
        <h2 className="text-title font-semibold">
          {referral.customer.name ?? "Customer"}
        </h2>
        <p className="text-ink-muted">How did the follow-up end?</p>
      </div>

      <fieldset
        aria-describedby={errors.outcome ? errorId : undefined}
        className="flex flex-col gap-2"
      >
        <legend className="sr-only">How it ended</legend>
        {errors.outcome && (
          <p id={errorId} className="text-label font-semibold text-danger">
            {errors.outcome}
          </p>
        )}
        {CLOSING_OUTCOMES.map((outcome, index) => (
          <label
            key={outcome.value}
            className={`flex min-h-touch cursor-pointer items-center gap-3 rounded-card border-2 bg-surface px-4 py-3 ${
              form.outcome === outcome.value ? "border-accent" : "border-border"
            }`}
          >
            <input
              ref={index === 0 ? firstOption : undefined}
              type="radio"
              name="outcome"
              value={outcome.value}
              checked={form.outcome === outcome.value}
              onChange={() =>
                setForm((current) => ({ ...current, outcome: outcome.value }))
              }
              className="size-5 shrink-0 accent-accent"
            />
            {outcome.label}
          </label>
        ))}
      </fieldset>

      <Input
        label="Note (optional)"
        hint="What happened, in a few words. Never a diagnosis."
        autoComplete="off"
        value={form.note}
        onChange={(event) =>
          setForm((current) => ({ ...current, note: event.target.value }))
        }
        error={errors.note}
      />

      <div className="flex flex-col gap-3">
        <Button type="submit">Record follow-up</Button>
        <Button variant="tinted" onClick={onCancel}>
          Back to referrals
        </Button>
      </div>
    </form>
  );
}
