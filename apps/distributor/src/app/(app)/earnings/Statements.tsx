"use client";

import { useState } from "react";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { EmptyState } from "@readerops/ui/StateMessage";
import { SampleDataNote } from "@readerops/ui/StatTiles";
import { ChevronRightIcon } from "@readerops/ui/icons";
import { formatDate } from "@readerops/core/formatDate";
import { formatLensPower } from "@readerops/core/lensPower";
import { formatPesewas } from "@readerops/core/money";
import {
  formatMonth,
  sampleStatements,
  type Statement,
} from "@/lib/statements";

/**
 * Past monthly statements (#120): each month's commission and whether it is paid, newest first.
 * Opening one shows its sales, one task per screen. Sample data until the server's #51.
 */
export function Statements() {
  const [statements] = useState(sampleStatements);
  const [open, setOpen] = useState<Statement | null>(null);

  function show(statement: Statement | null) {
    setOpen(statement);
    window.scrollTo(0, 0);
  }

  if (open) {
    return <StatementDetail statement={open} onBack={() => show(null)} />;
  }

  return (
    <>
      <section
        aria-labelledby="statements-heading"
        className="flex flex-col gap-3"
      >
        <h2 id="statements-heading" className="text-heading font-semibold">
          Monthly statements
        </h2>
        {statements.length === 0 ? (
          <EmptyState
            title="No statements yet"
            message="After your first month of sales, your statement shows here."
          />
        ) : (
          <ul className="divide-y divide-border rounded-card border border-border bg-surface">
            {statements.map((statement) => (
              <li key={statement.id}>
                <button
                  type="button"
                  onClick={() => show(statement)}
                  className="flex min-h-touch w-full items-center gap-3 px-4 py-3 text-left hover:bg-surface-hover"
                >
                  <span className="flex flex-col">
                    <span className="font-semibold">
                      {formatMonth(statement.month)}
                    </span>
                    <span className="text-label text-ink-muted">
                      {statement.lines.length}{" "}
                      {statement.lines.length === 1 ? "sale" : "sales"}
                    </span>
                  </span>
                  <span className="ml-auto flex flex-col items-end gap-1">
                    <span className="font-semibold tabular-nums">
                      {formatPesewas(statement.commission_pesewas)}
                    </span>
                    <PaidBadge statement={statement} />
                  </span>
                  <ChevronRightIcon className="size-5 shrink-0 text-ink-subtle" />
                </button>
              </li>
            ))}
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

function PaidBadge({ statement }: { statement: Statement }) {
  return statement.status === "paid" ? (
    <Badge tone="success">Paid</Badge>
  ) : (
    <Badge tone="warning">Not paid yet</Badge>
  );
}

/** One month: the total, when it was paid, and each verified sale. */
function StatementDetail({
  statement,
  onBack,
}: {
  statement: Statement;
  onBack: () => void;
}) {
  return (
    <>
      <section
        aria-labelledby="statement-heading"
        className="flex flex-col gap-2 rounded-sheet border border-border bg-surface px-gutter py-5 shadow-card"
      >
        <h2 id="statement-heading" className="text-heading font-semibold">
          {formatMonth(statement.month)}
        </h2>
        <p className="text-display font-semibold tabular-nums">
          {formatPesewas(statement.commission_pesewas)}
        </p>
        <p className="flex items-center gap-2 text-label text-ink-muted">
          <PaidBadge statement={statement} />
          {statement.paid_on && `on ${formatDate(statement.paid_on)}`}
        </p>
      </section>

      <section aria-labelledby="sales-heading" className="flex flex-col gap-3">
        <h3 id="sales-heading" className="text-heading font-semibold">
          Sales
        </h3>
        <ul className="divide-y divide-border rounded-card border border-border bg-surface">
          {statement.lines.map((line, index) => (
            <li
              key={`${line.sold_on}-${index}`}
              className="flex items-baseline gap-3 px-4 py-3"
            >
              <span className="font-semibold tabular-nums">
                {formatLensPower(line.lens_power)}
              </span>
              <span className="text-label text-ink-muted">
                {formatDate(line.sold_on)}
              </span>
              <span className="ml-auto font-semibold tabular-nums">
                {formatPesewas(line.commission_pesewas)}
              </span>
            </li>
          ))}
        </ul>
      </section>

      <Button variant="tinted" onClick={onBack}>
        Back to statements
      </Button>
    </>
  );
}
