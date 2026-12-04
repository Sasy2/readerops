"use client";

import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { AlertIcon, CheckIcon } from "@readerops/ui/icons";
import type { CreditSummary } from "@readerops/core/credit";
import { formatDate } from "@readerops/core/formatDate";
import { formatPesewas } from "@readerops/core/money";
import { pairs, paidSoFar, type MyCredit } from "@/lib/myCredit";

/**
 * GET /api/distributor/credit: the balance and when to pay (D-41), each delivery not yet fully
 * paid (D-42) and the repayments Eyecon recorded (D-43). Read only: Eyecon records repayments
 * when cash is handed over (A-62).
 */
export function Credit() {
  const credit = useApiData<{ data: MyCredit }>("/api/distributor/credit");

  if (credit.error) {
    return (
      <ApiDataError
        title="Could not load what you owe"
        error={credit.error}
        onRetry={credit.reload}
      />
    );
  }
  if (!credit.data) return <LoadingState />;
  const data = credit.data.data;

  return (
    <>
      <Balance credit={data} />
      <UnpaidDeliveries credit={data} />
      <Repayments credit={data} />
    </>
  );
}

/** The amount first, then when to pay: late (A-65), due (A-64) or nothing owed. */
function Balance({ credit }: { credit: CreditSummary }) {
  const owing = credit.balance_pesewas > 0;

  return (
    <section
      aria-label="Balance"
      className="flex flex-col gap-3 rounded-sheet border border-border bg-surface px-gutter py-5 shadow-card"
    >
      <p className="flex flex-col">
        <span className="text-display font-semibold tabular-nums">
          {formatPesewas(credit.balance_pesewas)}
        </span>
        <span className="text-label text-ink-muted">
          to pay Eyecon for stock
        </span>
      </p>
      {credit.overdue ? (
        <p className="flex items-start gap-2 rounded-card bg-danger-tint px-3 py-2.5 font-semibold text-danger">
          <AlertIcon className="mt-0.5 size-5 shrink-0" />
          Late: it was due on {formatDate(credit.next_due_on)}. Pay Eyecon as
          soon as you can.
        </p>
      ) : owing ? (
        <p className="text-body">
          Pay by <strong>{formatDate(credit.next_due_on)}</strong>. Hand the
          cash to Eyecon; they record it here.
        </p>
      ) : (
        <p className="flex items-center gap-2 font-semibold text-success">
          <CheckIcon className="size-5 shrink-0" />
          Paid up. You owe nothing.
        </p>
      )}
    </section>
  );
}

/** D-42: each delivery still to pay, oldest due first, with what is left on it. */
function UnpaidDeliveries({ credit }: { credit: MyCredit }) {
  if (credit.unpaid_charges.length === 0) return null;

  return (
    <section aria-labelledby="unpaid-heading" className="flex flex-col gap-3">
      <h2 id="unpaid-heading" className="text-heading font-semibold">
        Deliveries to pay
      </h2>
      <ul className="divide-y divide-border rounded-card border border-border bg-surface">
        {credit.unpaid_charges.map((charge) => {
          const paid = paidSoFar(charge);
          return (
            <li
              key={charge.allocation_id}
              className={`flex items-start gap-3 px-4 py-3 ${charge.overdue ? "bg-danger-tint" : ""}`}
            >
              <span className="flex flex-col gap-0.5">
                <span className="font-semibold">
                  Delivery of {pairs(charge.quantity)}
                </span>
                <span className="text-label text-ink-muted">
                  Due {formatDate(charge.due_on)}
                  {paid > 0 && `. ${formatPesewas(paid)} paid so far`}
                </span>
                {charge.overdue && <Badge tone="danger">Late</Badge>}
              </span>
              <span className="ml-auto flex flex-col items-end">
                <span className="font-semibold whitespace-nowrap tabular-nums">
                  {formatPesewas(charge.remaining_pesewas)}
                </span>
                <span className="text-caption text-ink-subtle">left</span>
              </span>
            </li>
          );
        })}
      </ul>
    </section>
  );
}

/** D-43: cash Eyecon recorded, newest first. */
function Repayments({ credit }: { credit: MyCredit }) {
  return (
    <section
      aria-labelledby="repayments-heading"
      className="flex flex-col gap-3"
    >
      <h2 id="repayments-heading" className="text-heading font-semibold">
        Repayments
      </h2>
      {credit.repayments.length === 0 ? (
        <EmptyState
          title="No repayments yet"
          message="When you hand cash to Eyecon, they record it and it shows here."
        />
      ) : (
        <ul className="divide-y divide-border rounded-card border border-border bg-surface">
          {credit.repayments.map((repayment) => (
            <li
              key={repayment.id}
              className="flex items-baseline gap-3 px-4 py-3"
            >
              <span className="text-label text-ink-muted">
                Paid {formatDate(repayment.paid_on ?? repayment.created_at)}
              </span>
              <span className="ml-auto font-semibold text-success tabular-nums">
                {formatPesewas(repayment.amount_pesewas)}
              </span>
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}
