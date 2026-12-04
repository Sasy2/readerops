"use client";

import { useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { LoadingState } from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { formatDate, todayIso } from "@readerops/core/formatDate";
import { formatPesewas } from "@readerops/core/money";
import {
  creditStatus,
  describeEntry,
  readRepayment,
  type DistributorCredit,
  type RepaymentErrors,
} from "@/lib/credit";

/**
 * A-62 to A-67: one distributor's balance, the record-repayment form while they owe anything,
 * and the full history, newest first (GET /api/admin/distributors/{id}/credit).
 */
export function CreditSection({
  distributorId,
  name,
}: {
  distributorId: string;
  name: string;
}) {
  const credit = useApiData<{ data: DistributorCredit }>(
    `/api/admin/distributors/${distributorId}/credit`,
  );
  const data = credit.data?.data;

  return (
    <section
      id="credit"
      aria-labelledby="credit-heading"
      className="flex scroll-mt-section flex-col gap-3"
    >
      <h2 id="credit-heading" className="text-heading font-semibold">
        Credit
      </h2>
      {credit.error ? (
        <ApiDataError
          title="Could not load their credit"
          error={credit.error}
          onRetry={credit.reload}
        />
      ) : !data ? (
        <LoadingState />
      ) : (
        <>
          <Card className="flex flex-col gap-5">
            <Balance credit={data} />
            {data.balance_pesewas > 0 && (
              <RepaymentForm
                distributorId={distributorId}
                name={name}
                owed={data.balance_pesewas}
                onSaved={credit.reload}
              />
            )}
          </Card>
          <History credit={data} />
        </>
      )}
    </section>
  );
}

function Balance({ credit }: { credit: DistributorCredit }) {
  const status = creditStatus(credit);
  return (
    <div className="flex flex-wrap items-end justify-between gap-3">
      <div className="flex flex-col gap-0.5">
        <p className="text-label text-ink-muted">They owe</p>
        <p className="text-display font-semibold tabular-nums">
          {formatPesewas(credit.balance_pesewas)}
        </p>
        <p
          className={
            credit.overdue ? "font-semibold text-danger" : "text-ink-muted"
          }
        >
          {credit.next_due_on
            ? `${credit.overdue ? "Was due" : "Next due"} ${formatDate(credit.next_due_on)}`
            : "Nothing due"}
        </p>
      </div>
      <Badge tone={status.tone}>{status.label}</Badge>
    </div>
  );
}

/**
 * POST /api/admin/distributors/{id}/repayments: cash handed over in person. The signed-in admin
 * is recorded as the one who received it (A-63).
 */
function RepaymentForm({
  distributorId,
  name,
  owed,
  onSaved,
}: {
  distributorId: string;
  name: string;
  owed: number;
  onSaved: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [amount, setAmount] = useState("");
  const [paidOn, setPaidOn] = useState(todayIso());
  const [note, setNote] = useState("");
  const [errors, setErrors] = useState<RepaymentErrors>({});
  const [saving, setSaving] = useState(false);

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const { errors: found, body } = readRepayment(
      amount,
      paidOn,
      note,
      owed,
      todayIso(),
    );
    setErrors(found);
    if (!body) return;

    setSaving(true);
    try {
      await apiRequest(`/api/admin/distributors/${distributorId}/repayments`, {
        method: "POST",
        body,
      });
      showToast(`${formatPesewas(body.amount_pesewas)} recorded from ${name}`);
      setAmount("");
      setNote("");
      onSaved();
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        setErrors({
          amount: error.details?.amount_pesewas?.[0],
          paidOn: error.details?.paid_on?.[0],
          note: error.details?.note?.[0],
        });
      } else {
        showApiError(error);
      }
    } finally {
      setSaving(false);
    }
  }

  return (
    <form
      noValidate
      onSubmit={save}
      aria-labelledby="repayment-heading"
      className="flex flex-col gap-4 border-t border-border pt-5"
    >
      <h3 id="repayment-heading" className="font-semibold">
        Record a repayment
      </h3>
      <div className="grid gap-4 sm:grid-cols-2">
        <Input
          label="Amount paid (GH₵)"
          inputMode="decimal"
          autoComplete="off"
          value={amount}
          onChange={(event) => setAmount(event.target.value)}
          error={errors.amount}
        />
        <Input
          label="Paid on"
          type="date"
          max={todayIso()}
          value={paidOn}
          onChange={(event) => setPaidOn(event.target.value)}
          error={errors.paidOn}
        />
      </div>
      <Input
        label="Note (optional)"
        hint="For example the receipt number"
        autoComplete="off"
        value={note}
        onChange={(event) => setNote(event.target.value)}
        error={errors.note}
      />
      <div className="sm:w-64">
        <Button type="submit" variant="tinted" loading={saving}>
          {saving ? "Recording…" : "Record repayment"}
        </Button>
      </div>
    </form>
  );
}

/** A-67: every entry, newest first. Entries are never changed or deleted, so this is complete. */
function History({ credit }: { credit: DistributorCredit }) {
  if (credit.entries.length === 0) {
    return (
      <p className="rounded-card border border-border bg-surface px-4 py-3 text-ink-muted">
        No credit history yet. A charge is added when they confirm a delivery.
      </p>
    );
  }
  return (
    <ul
      aria-label="Credit history"
      className="divide-y divide-border rounded-card border border-border bg-surface"
    >
      {credit.entries.map((entry) => {
        const { title, detail } = describeEntry(entry);
        return (
          <li
            key={entry.id}
            className="flex items-start justify-between gap-4 px-4 py-3"
          >
            <div className="flex min-w-0 flex-col">
              <p className="font-semibold">{title}</p>
              <p className="text-label break-words text-ink-muted">{detail}</p>
              <p className="text-caption text-ink-subtle">
                Recorded {formatDate(entry.created_at)}
              </p>
            </div>
            <p
              className={`font-semibold whitespace-nowrap tabular-nums ${entry.amount_pesewas < 0 ? "text-success" : ""}`}
            >
              {entry.amount_pesewas < 0 ? "−" : "+"}
              {formatPesewas(Math.abs(entry.amount_pesewas))}
            </p>
          </li>
        );
      })}
    </ul>
  );
}
