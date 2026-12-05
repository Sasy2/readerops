"use client";

import { Download } from "lucide-react";
import {
  useCallback,
  useEffect,
  useRef,
  useState,
  type FormEvent,
} from "react";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import {
  EmptyState,
  ErrorState,
  LoadingState,
} from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { formatDate, todayIso } from "@readerops/core/formatDate";
import { formatPesewas } from "@readerops/core/money";
import { Figures, Panel } from "@/components/admin/Page";
import {
  REFERENCE_MAX_LENGTH,
  formatMonth,
  listStatements,
  markStatementPaid,
  paidMessage,
  payoutCsv,
  payoutMonths,
  payoutTotals,
  readPayment,
  statementStatus,
  type PaymentErrors,
  type PayoutStatement,
} from "@/lib/payouts";

/**
 * The month picker, its totals, the CSV download and the statement list (#102). A month is
 * paid after it ends, so last month opens first.
 */
export function Payouts() {
  const [months] = useState(() => payoutMonths(new Date()));
  const [month, setMonth] = useState(months[0]);
  const statements = useStatements(month);
  const [paying, setPaying] = useState<PayoutStatement | null>(null);
  const rows = statements.data;
  const totals = rows && payoutTotals(rows);
  const unpaid = rows?.filter(
    (row) => row.status === "unpaid" && row.verified_pesewas > 0,
  );

  return (
    <>
      <div className="sm:w-72">
        <Select
          label="Month"
          value={month}
          onChange={(event) => setMonth(event.target.value)}
        >
          {months.map((option) => (
            <option key={option} value={option}>
              {formatMonth(option)}
            </option>
          ))}
        </Select>
      </div>

      {totals && rows.length > 0 && (
        <Figures
          items={[
            {
              label: "To pay",
              value: formatPesewas(totals.toPay),
              note: unpaid?.length
                ? `${unpaid.length} ${unpaid.length === 1 ? "distributor" : "distributors"} not paid yet`
                : "Everyone is paid",
            },
            { label: "Paid", value: formatPesewas(totals.paid) },
            {
              label: "Held back",
              value: formatPesewas(totals.heldBack),
              // A-48: only verified commission is paid; flagged sales wait for a review.
              note: "Waiting for a quality check, not paid this month",
            },
          ]}
        />
      )}

      <Panel
        id="statements-heading"
        title={`Statements for ${formatMonth(month)}`}
        description="Pay each distributor, then record the payment here."
        count={rows?.length}
        action={
          unpaid && unpaid.length > 0 ? <CsvButton month={month} /> : undefined
        }
      >
        {/* TODO(#51, #52): remove once the statements come from the API. */}
        <p className="text-caption text-ink-subtle">
          Sample data: the payouts API is not ready yet.
        </p>
        {statements.error ? (
          <ErrorState
            title="Could not load statements"
            action={
              <Button variant="tinted" onClick={statements.reload}>
                Try again
              </Button>
            }
          />
        ) : !rows ? (
          <LoadingState title="Loading statements…" />
        ) : rows.length === 0 ? (
          <EmptyState
            title={`No statements for ${formatMonth(month)}`}
            message="Statements show here once a month with sales has ended."
          />
        ) : (
          <StatementTable
            rows={rows}
            busy={statements.loading}
            onPay={setPaying}
          />
        )}
      </Panel>

      {/* A new key per statement starts the form empty each time. */}
      <MarkPaidDialog
        key={paying?.id ?? "closed"}
        statement={paying}
        onClose={() => setPaying(null)}
        onSaved={statements.reload}
      />
    </>
  );
}

/** Loads a month's statements; keeps the last answer on screen while reloading. */
function useStatements(month: string) {
  const [attempt, setAttempt] = useState(0);
  const [result, setResult] = useState<{
    key: string;
    data?: PayoutStatement[];
    error?: unknown;
  } | null>(null);
  const key = `${attempt}:${month}`;

  useEffect(() => {
    let current = true;
    listStatements(month)
      .then((data) => current && setResult({ key, data }))
      .catch((error: unknown) => current && setResult({ key, error }));
    return () => {
      current = false;
    };
  }, [month, key]);

  const reload = useCallback(() => setAttempt((count) => count + 1), []);
  const fresh = result?.key === key;
  return {
    // A different month's rows are never shown under this month's title.
    data: result?.key.endsWith(`:${month}`) ? result.data : undefined,
    loading: !fresh,
    error: fresh ? result.error : undefined,
    reload,
  };
}

/** A-50: downloads the month's payout CSV (name, phone, amount) for the payment provider. */
function CsvButton({ month }: { month: string }) {
  const showApiError = useApiErrorToast();
  const [downloading, setDownloading] = useState(false);

  async function download() {
    if (downloading) return;
    setDownloading(true);
    try {
      const csv = await payoutCsv(month);
      const url = URL.createObjectURL(
        new Blob([csv.text], { type: "text/csv;charset=utf-8" }),
      );
      const link = document.createElement("a");
      link.href = url;
      link.download = csv.filename;
      link.click();
      // Revoking straight after click() can cancel the download in Chrome, so wait a moment.
      setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (error) {
      showApiError(error);
    } finally {
      setDownloading(false);
    }
  }

  return (
    <div className="sm:w-56">
      <Button
        variant="tinted"
        icon={<Download className="size-5" />}
        loading={downloading}
        onClick={download}
      >
        Download CSV
      </Button>
    </div>
  );
}

function StatementTable({
  rows,
  busy,
  onPay,
}: {
  rows: PayoutStatement[];
  busy: boolean;
  onPay: (statement: PayoutStatement) => void;
}) {
  return (
    <>
      {/* Phones get one card per statement, so the amount and the action are never off-screen. */}
      <ul
        aria-busy={busy || undefined}
        className="flex flex-col gap-3 sm:hidden"
      >
        {rows.map((row) => (
          <StatementCard key={row.id} row={row} onPay={onPay} />
        ))}
      </ul>
      <div className="hidden overflow-x-auto rounded-sheet glass sm:block">
        <table
          aria-busy={busy || undefined}
          className="w-full min-w-2xl text-left tabular-nums"
        >
          <thead className="text-label text-accent-deep">
            <tr>
              <th scope="col" className="px-4 py-3 font-semibold">
                Distributor
              </th>
              <th scope="col" className="px-4 py-3 text-right font-semibold">
                Sales
              </th>
              <th scope="col" className="px-4 py-3 text-right font-semibold">
                Amount
              </th>
              <th scope="col" className="px-4 py-3 font-semibold">
                Status
              </th>
              <th scope="col" className="px-4 py-3 font-semibold">
                <span className="sr-only">Action</span>
              </th>
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => {
              const status = statementStatus(row);
              return (
                <tr key={row.id} className="align-top">
                  <th scope="row" className="px-4 py-3 font-normal">
                    <p className="font-semibold">{row.distributor.full_name}</p>
                    <p className="text-label text-ink-muted">
                      {row.distributor.phone}
                    </p>
                  </th>
                  <td className="px-4 py-3 text-right">{row.sales_count}</td>
                  <td className="px-4 py-3 text-right whitespace-nowrap">
                    <p className="font-semibold">
                      {formatPesewas(row.verified_pesewas)}
                    </p>
                    {row.pending_pesewas > 0 && (
                      <p className="text-label text-ink-muted">
                        {formatPesewas(row.pending_pesewas)} held back
                      </p>
                    )}
                  </td>
                  <td className="px-4 py-3">
                    <Badge tone={status.tone}>{status.label}</Badge>
                    {row.status === "paid" && (
                      <p className="mt-1 text-label text-ink-muted">
                        {formatDate(row.paid_on)} · {row.payment_reference}
                      </p>
                    )}
                  </td>
                  <td className="px-4 py-3 text-right">
                    {status.label === "Unpaid" && (
                      <button
                        type="button"
                        onClick={() => onPay(row)}
                        className="min-h-touch rounded-pill px-4 font-semibold whitespace-nowrap text-accent hover:bg-accent-tint"
                      >
                        Mark as paid
                        <span className="sr-only">
                          : {row.distributor.full_name}
                        </span>
                      </button>
                    )}
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>
    </>
  );
}

function StatementCard({
  row,
  onPay,
}: {
  row: PayoutStatement;
  onPay: (statement: PayoutStatement) => void;
}) {
  const status = statementStatus(row);
  return (
    <li className="flex flex-col gap-3 rounded-sheet glass p-4 tabular-nums">
      <div className="flex items-start justify-between gap-3">
        <div className="flex min-w-0 flex-col">
          <p className="font-semibold">{row.distributor.full_name}</p>
          <p className="text-label text-ink-muted">{row.distributor.phone}</p>
        </div>
        <Badge tone={status.tone}>{status.label}</Badge>
      </div>
      <div className="flex items-end justify-between gap-3">
        <div className="flex flex-col">
          <p className="text-heading font-semibold">
            {formatPesewas(row.verified_pesewas)}
          </p>
          <p className="text-label text-ink-muted">
            {row.sales_count} {row.sales_count === 1 ? "sale" : "sales"}
            {row.pending_pesewas > 0 &&
              ` · ${formatPesewas(row.pending_pesewas)} held back`}
          </p>
        </div>
      </div>
      {row.status === "paid" && (
        <p className="text-label text-ink-muted">
          Paid {formatDate(row.paid_on)} · {row.payment_reference}
        </p>
      )}
      {status.label === "Unpaid" && (
        <Button variant="tinted" onClick={() => onPay(row)}>
          Mark as paid
          <span className="sr-only">: {row.distributor.full_name}</span>
        </Button>
      )}
    </li>
  );
}

/**
 * A-51: the date and payment reference for one statement, in a native <dialog> (focus stays
 * inside, Escape closes it). Paying the wrong person is hard to undo, so it names who and how
 * much before saving.
 */
function MarkPaidDialog({
  statement,
  onClose,
  onSaved,
}: {
  statement: PayoutStatement | null;
  onClose: () => void;
  onSaved: () => void;
}) {
  const dialog = useRef<HTMLDialogElement>(null);
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [paidOn, setPaidOn] = useState(todayIso());
  const [reference, setReference] = useState("");
  const [errors, setErrors] = useState<PaymentErrors>({});
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    if (statement) dialog.current?.showModal();
  }, [statement]);

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!statement || saving) return;
    const { errors: found, body } = readPayment(paidOn, reference, todayIso());
    setErrors(found);
    if (!body) return;

    setSaving(true);
    try {
      await markStatementPaid(statement.id, body);
      showToast(paidMessage(statement));
      dialog.current?.close();
      onSaved();
    } catch (error) {
      showApiError(error);
    } finally {
      setSaving(false);
    }
  }

  return (
    <dialog
      ref={dialog}
      aria-labelledby="mark-paid-heading"
      onClose={onClose}
      className="m-auto w-[min(28rem,calc(100vw-2rem))] rounded-sheet bg-surface p-0 text-ink backdrop:bg-ink/30"
    >
      {statement && (
        <form noValidate onSubmit={save} className="flex flex-col gap-5 p-5">
          <div className="flex flex-col gap-1">
            <h2 id="mark-paid-heading" className="text-heading font-semibold">
              Mark as paid
            </h2>
            <p className="text-ink-muted">
              {statement.distributor.full_name},{" "}
              <span className="font-semibold text-ink tabular-nums">
                {formatPesewas(statement.verified_pesewas)}
              </span>{" "}
              for {formatMonth(statement.month)}
            </p>
          </div>
          <Input
            label="Paid on"
            type="date"
            max={todayIso()}
            value={paidOn}
            onChange={(event) => setPaidOn(event.target.value)}
            error={errors.paidOn}
          />
          <Input
            label="Payment reference"
            hint="For example the mobile money transaction ID"
            autoComplete="off"
            maxLength={REFERENCE_MAX_LENGTH}
            value={reference}
            onChange={(event) => setReference(event.target.value)}
            error={errors.reference}
          />
          <div className="flex flex-col-reverse gap-2 sm:flex-row">
            <Button
              type="button"
              variant="tinted"
              onClick={() => dialog.current?.close()}
            >
              Cancel
            </Button>
            <Button type="submit" loading={saving}>
              {saving ? "Saving…" : "Mark as paid"}
            </Button>
          </div>
        </form>
      )}
    </dialog>
  );
}
