"use client";

import Link from "next/link";
import { useRef, useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { TopModal } from "@readerops/ui/TopModal";
import { ChevronRightIcon } from "@readerops/ui/icons";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest, type ApiPage } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatLensPower, stockedLensPowers } from "@readerops/core/lensPower";
import type { StockRequest } from "@readerops/core/stockRequest";
import {
  EMPTY_REQUEST,
  serverStockRequestErrors,
  stockRequestBody,
  validateStockRequest,
  type StockRequestErrors,
  type StockRequestForm,
} from "@/lib/stockRequest";

const POWERS = stockedLensPowers();

/** The request form and the list of requests: sending one shows it at the top of the list. */
export function StockRequests() {
  const [page, setPage] = useState(1);
  const requests = useApiData<ApiPage<StockRequest>>(
    `/api/distributor/stock-requests?page=${page}`,
  );

  function sent() {
    if (page === 1) requests.reload();
    else setPage(1);
  }

  return (
    <>
      <section aria-labelledby="ask-heading" className="flex flex-col gap-3">
        <h2 id="ask-heading" className="text-heading font-semibold">
          Ask for more stock
        </h2>
        <Card>
          <RequestForm onSent={sent} />
        </Card>
      </section>
      <RequestList requests={requests} page={page} onPage={setPage} />
    </>
  );
}

/**
 * POST /api/distributor/stock-requests. Without a connection nothing is sent: a message says so
 * and the form keeps what was typed, to send once connected. (Queueing it to send later waits
 * for the offline queue, #107.)
 */
function RequestForm({ onSent }: { onSent: () => void }) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [form, setForm] = useState<StockRequestForm>(EMPTY_REQUEST);
  const [errors, setErrors] = useState<StockRequestErrors>({});
  const [sending, setSending] = useState(false);
  const [offline, setOffline] = useState(false);
  const fields = useRef<
    Partial<Record<keyof StockRequestForm, HTMLElement | null>>
  >({});

  function change(field: keyof StockRequestForm, value: string) {
    setForm((current) => ({ ...current, [field]: value }));
  }

  function focusFirstError(found: StockRequestErrors) {
    const first = (["power", "quantity", "note"] as const).find(
      (field) => found[field],
    );
    if (first) fields.current[first]?.focus();
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (sending) return;
    const found = validateStockRequest(form);
    setErrors(found);
    if (Object.values(found).some(Boolean)) return focusFirstError(found);

    setSending(true);
    try {
      await apiRequest("/api/distributor/stock-requests", {
        method: "POST",
        body: stockRequestBody(form),
      });
      showToast(
        `Request sent: ${form.quantity.trim()} pairs of ${formatLensPower(Number(form.power))}`,
      );
      setForm(EMPTY_REQUEST);
      onSent();
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        const fromServer = serverStockRequestErrors(error.details);
        setErrors(fromServer);
        focusFirstError(fromServer);
      } else if (error instanceof ApiError && error.code === "network_error") {
        setOffline(true);
      } else {
        showApiError(error);
      }
    } finally {
      setSending(false);
    }
  }

  return (
    <form noValidate onSubmit={submit} className="flex flex-col gap-5">
      <div className="grid grid-cols-2 gap-3">
        <Select
          ref={(element) => {
            fields.current.power = element;
          }}
          label="Lens power"
          value={form.power}
          onChange={(event) => change("power", event.target.value)}
          error={errors.power}
        >
          <option value="">Choose</option>
          {POWERS.map((power) => (
            <option key={power} value={String(power)}>
              {formatLensPower(power)}
            </option>
          ))}
        </Select>
        <Input
          ref={(element) => {
            fields.current.quantity = element;
          }}
          label="Pairs"
          inputMode="numeric"
          autoComplete="off"
          value={form.quantity}
          onChange={(event) => change("quantity", event.target.value)}
          error={errors.quantity}
        />
      </div>
      <Input
        ref={(element) => {
          fields.current.note = element;
        }}
        label="Note (optional)"
        hint="For example: market day on Friday"
        autoComplete="off"
        value={form.note}
        onChange={(event) => change("note", event.target.value)}
        error={errors.note}
      />
      <Button type="submit" loading={sending}>
        {sending ? "Sending…" : "Send request"}
      </Button>
      {offline && (
        <TopModal
          title="Not sent: no connection"
          message="Your request is still filled in. Send it again when you have internet."
          onClose={() => setOffline(false)}
        />
      )}
    </form>
  );
}

/**
 * GET /api/distributor/stock-requests: your own requests, newest first, 50 per page. Each one
 * opens in full at `/stock?request={id}`.
 */
function RequestList({
  requests,
  page,
  onPage,
}: {
  requests: ReturnType<typeof useApiData<ApiPage<StockRequest>>>;
  page: number;
  onPage: (page: number) => void;
}) {
  const meta = requests.data?.meta;

  return (
    <section aria-labelledby="mine-heading" className="flex flex-col gap-3">
      <h2 id="mine-heading" className="text-heading font-semibold">
        Your requests
      </h2>
      {requests.error ? (
        <ApiDataError
          title="Could not load your requests"
          error={requests.error}
          onRetry={requests.reload}
        />
      ) : !requests.data ? (
        <LoadingState />
      ) : requests.data.data.length === 0 ? (
        <EmptyState
          title="No requests yet"
          message="When you ask for more stock, it shows here."
        />
      ) : (
        <ul
          aria-busy={requests.loading || undefined}
          className="flex flex-col gap-2"
        >
          {requests.data.data.map((request) => (
            <li key={request.id}>
              <Link
                href={`/stock?request=${request.id}`}
                className="flex min-h-touch items-center gap-3 rounded-card bg-surface px-4 py-3.5 active:bg-accent-tint"
              >
                <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                  <span className="flex items-baseline justify-between gap-3">
                    <span className="text-heading font-semibold tabular-nums">
                      {formatLensPower(request.lens_power)}
                    </span>
                    <span className="font-semibold tabular-nums">
                      {request.quantity}{" "}
                      {request.quantity === 1 ? "pair" : "pairs"}
                    </span>
                  </span>
                  <span className="truncate text-label text-ink-muted">
                    Asked {formatDate(request.created_at)}
                    {request.note ? `. ${request.note}` : ""}
                  </span>
                </span>
                <span
                  aria-hidden="true"
                  className="flex size-10 shrink-0 items-center justify-center rounded-pill bg-canvas"
                >
                  <ChevronRightIcon className="size-5" />
                </span>
              </Link>
            </li>
          ))}
        </ul>
      )}
      {meta && meta.last_page > 1 && (
        <nav aria-label="Request pages" className="flex flex-col gap-3">
          <p className="text-center text-label text-ink-muted">
            Page {meta.current_page} of {meta.last_page}
          </p>
          <div className="flex gap-3">
            {page > 1 && (
              <Button variant="tinted" onClick={() => onPage(page - 1)}>
                Newer
              </Button>
            )}
            {page < meta.last_page && (
              <Button variant="tinted" onClick={() => onPage(page + 1)}>
                Older
              </Button>
            )}
          </div>
        </nav>
      )}
    </section>
  );
}
