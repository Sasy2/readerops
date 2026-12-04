import type { Metadata } from "next";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { EmptyState } from "@readerops/ui/StateMessage";
import { SampleDataNote } from "@readerops/ui/StatTiles";
import { AlertIcon, CheckIcon } from "@readerops/ui/icons";
import { describeEntry, type CreditSummary } from "@readerops/core/credit";
import { formatDate } from "@readerops/core/formatDate";
import { formatPesewas } from "@readerops/core/money";
import { sampleMyCredit } from "@/lib/myCredit";

export const metadata: Metadata = { title: "What you owe · ReaderOps" };

/**
 * /credit (#110, D-41 to D-43): what the distributor owes Eyecon for stock, when it is due, and
 * every charge and repayment. Read only: Eyecon records repayments when cash is handed over in
 * person (A-62). Sample data until the server's #41.
 */
export default function CreditPage() {
  const credit = sampleMyCredit();

  return (
    <>
      <h1 className="text-title font-semibold">What you owe</h1>
      <Balance credit={credit} />

      <section
        aria-labelledby="history-heading"
        className="flex flex-col gap-3"
      >
        <h2 id="history-heading" className="text-heading font-semibold">
          History
        </h2>
        {credit.entries.length === 0 ? (
          <EmptyState
            title="Nothing yet"
            message="When you confirm a stock delivery, what it costs shows here."
          />
        ) : (
          <ul className="divide-y divide-border rounded-card border border-border bg-surface">
            {credit.entries.map((entry) => {
              const { title, detail } = describeEntry(entry);
              const lowers = entry.amount_pesewas < 0;
              return (
                <li key={entry.id} className="flex items-start gap-3 px-4 py-3">
                  <span className="flex flex-col">
                    <span className="font-semibold">{title}</span>
                    <span className="text-label text-ink-muted">{detail}</span>
                  </span>
                  <span
                    className={`ml-auto font-semibold whitespace-nowrap tabular-nums ${lowers ? "text-success" : ""}`}
                  >
                    {formatPesewas(entry.amount_pesewas)}
                  </span>
                </li>
              );
            })}
          </ul>
        )}
        <SampleDataNote />
      </section>

      <ButtonLink href="/profile" variant="tinted">
        Back to profile
      </ButtonLink>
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
