"use client";

import Link from "next/link";
import { useState, type FormEvent, type ReactNode } from "react";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import { TopModal } from "@readerops/ui/TopModal";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import type { Distributor } from "@/lib/distributors";
import {
  CLOSING_OUTCOMES,
  customerName,
  referralBadge,
  referralReason,
  type Referral,
} from "@/lib/referrals";

type Props = {
  referral: Referral;
  /** Active distributors: only they can be assigned (A-46). */
  distributors: Distributor[];
  distributorsError?: unknown;
  onRetryDistributors: () => void;
  onChanged: () => void;
  /** On the board, the customer's name opens the referral's own page. */
  linkToPage?: boolean;
  /** The customer's heading: h3 under the board's heading, h2 on the referral's own page. */
  headingLevel?: "h2" | "h3";
};

/**
 * One referral: who, why, how long it has waited, who follows it up. An open one can be
 * assigned (again) and closed; a closed one is final (409 on the server).
 */
export function ReferralCard(props: Props) {
  const { referral } = props;
  const badge = referralBadge(referral);
  const open = referral.status === "open";
  const Heading = props.headingLevel ?? "h3";

  return (
    <article className="flex flex-col gap-4 rounded-card border border-border bg-surface p-gutter shadow-card">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="flex min-w-0 flex-col">
          <Heading className="text-heading font-semibold">
            {props.linkToPage ? (
              <Link
                href={`/referrals/${referral.id}`}
                className="text-accent hover:underline"
              >
                {customerName(referral)}
              </Link>
            ) : (
              customerName(referral)
            )}
          </Heading>
          {referral.customer.phone && (
            <a
              href={`tel:${referral.customer.phone}`}
              className="w-fit text-accent underline"
            >
              {referral.customer.phone}
            </a>
          )}
        </div>
        <Badge tone={badge.tone}>{badge.label}</Badge>
      </div>

      <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-3">
        <Fact term="Why">{referralReason(referral.reason)}</Fact>
        <Fact term="Screened">
          {formatDate(referral.created_at)}
          {referral.screened_by ? ` by ${referral.screened_by.full_name}` : ""}
        </Fact>
        <Fact term="Following up">
          {referral.assignee?.full_name ?? (
            <span className="text-warning">Nobody yet</span>
          )}
        </Fact>
        {!open && (
          <Fact term="Closed">
            {formatDate(referral.closed_at)}
            {referral.close_note ? `. ${referral.close_note}` : ""}
          </Fact>
        )}
      </dl>

      {open && <OpenActions {...props} />}
    </article>
  );
}

function Fact({ term, children }: { term: string; children: ReactNode }) {
  return (
    <div className="flex flex-col gap-0.5">
      <dt className="text-label text-ink-muted">{term}</dt>
      <dd className="font-semibold break-words">{children}</dd>
    </div>
  );
}

/** Assign (PUT …/assignee, A-46) inline, and Close (POST …/close, A-47) in a confirmation. */
function OpenActions({
  referral,
  distributors,
  distributorsError,
  onRetryDistributors,
  onChanged,
}: Props) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [assignee, setAssignee] = useState(referral.assignee?.id ?? "");
  const [assignError, setAssignError] = useState<string>();
  const [assigning, setAssigning] = useState(false);
  const [closing, setClosing] = useState(false);

  /** A closed referral is final: someone closed it meanwhile, so show the current list. */
  function handleFailure(error: unknown) {
    showApiError(error);
    if (error instanceof ApiError && error.code === "conflict") onChanged();
  }

  async function assign(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (assigning) return;
    if (!assignee) return setAssignError("Choose who follows this up");
    setAssignError(undefined);
    setAssigning(true);
    try {
      await apiRequest(`/api/admin/referrals/${referral.id}/assignee`, {
        method: "PUT",
        body: { distributor_id: assignee },
      });
      const name = distributors.find((d) => d.id === assignee)?.full_name;
      showToast(`${name ?? "They"} will follow up ${customerName(referral)}`);
      onChanged();
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        setAssignError(error.details?.distributor_id?.[0] ?? error.message);
      } else {
        handleFailure(error);
      }
    } finally {
      setAssigning(false);
    }
  }

  return (
    <div className="flex flex-col gap-4 border-t border-border pt-4 md:flex-row md:items-end">
      <form
        noValidate
        onSubmit={assign}
        className="flex flex-1 flex-col gap-3 sm:flex-row sm:items-end"
      >
        <div className="flex-1">
          {distributorsError ? (
            <Button variant="tinted" onClick={onRetryDistributors}>
              Could not load distributors. Try again
            </Button>
          ) : (
            <Select
              label="Who follows up"
              value={assignee}
              onChange={(event) => setAssignee(event.target.value)}
              error={assignError}
            >
              <option value="">Choose a distributor</option>
              {distributors.map((distributor) => (
                <option key={distributor.id} value={distributor.id}>
                  {distributor.full_name}
                  {distributor.region ? `, ${distributor.region.name}` : ""}
                </option>
              ))}
            </Select>
          )}
        </div>
        <div className="sm:w-40">
          <Button type="submit" variant="tinted" loading={assigning}>
            {referral.assignee ? "Reassign" : "Assign"}
          </Button>
        </div>
      </form>
      <div className="md:w-48">
        <Button variant="tinted" onClick={() => setClosing(true)}>
          Close referral
        </Button>
      </div>
      {closing && (
        <CloseModal
          referral={referral}
          onClose={() => setClosing(false)}
          onDone={() => {
            setClosing(false);
            onChanged();
          }}
          onFailure={handleFailure}
        />
      )}
    </div>
  );
}

/** A-47: how it ended, and an optional note. Never a diagnosis (S-75). */
function CloseModal({
  referral,
  onClose,
  onDone,
  onFailure,
}: {
  referral: Referral;
  onClose: () => void;
  onDone: () => void;
  onFailure: (error: unknown) => void;
}) {
  const showToast = useToast();
  const [outcome, setOutcome] = useState("");
  const [note, setNote] = useState("");
  const [errors, setErrors] = useState<{ outcome?: string; note?: string }>({});
  const [saving, setSaving] = useState(false);

  async function close() {
    if (saving) return;
    const found = {
      outcome: outcome ? undefined : "Choose how it ended",
      note:
        note.trim().length > 255 ? "Use 255 characters or fewer" : undefined,
    };
    setErrors(found);
    if (found.outcome || found.note) return;

    setSaving(true);
    try {
      await apiRequest(`/api/admin/referrals/${referral.id}/close`, {
        method: "POST",
        body: { status: outcome, note: note.trim() || null },
      });
      showToast(`Referral for ${customerName(referral)} closed`);
      onDone();
    } catch (error) {
      setSaving(false);
      if (error instanceof ApiError && error.code === "validation_failed") {
        setErrors({
          outcome: error.details?.status?.[0],
          note: error.details?.note?.[0],
        });
      } else {
        onFailure(error);
        onClose();
      }
    }
  }

  return (
    <TopModal
      title={`Close the referral for ${customerName(referral)}?`}
      message="A closed referral cannot be opened again."
      actionLabel={saving ? "Closing…" : "Close referral"}
      cancelLabel="Keep open"
      onAction={close}
      onClose={onClose}
      loading={saving}
    >
      <Select
        label="How did it end?"
        value={outcome}
        onChange={(event) => setOutcome(event.target.value)}
        error={errors.outcome}
      >
        <option value="">Choose</option>
        {CLOSING_OUTCOMES.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </Select>
      <Input
        label="Note (optional)"
        hint="For example the clinic they went to. Never a diagnosis."
        autoComplete="off"
        value={note}
        onChange={(event) => setNote(event.target.value)}
        error={errors.note}
      />
    </TopModal>
  );
}
