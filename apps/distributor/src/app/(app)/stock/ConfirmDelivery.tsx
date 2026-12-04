"use client";

import { useRef, useState, type FormEvent } from "react";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { TopModal } from "@readerops/ui/TopModal";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import type { Allocation } from "@readerops/core/allocation";
import { ApiError, apiRequest } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatLensPower } from "@readerops/core/lensPower";
import {
  deliveryBody,
  deliveryForm,
  hasDeliveryErrors,
  serverDeliveryErrors,
  shortfall,
  validateDelivery,
  type DeliveryErrors,
} from "@/lib/delivery";

/** What needs the distributor's attention at the top of the screen, if anything. */
type Notice =
  | { kind: "confirm"; received: number }
  | { kind: "offline" }
  | { kind: "already" }
  | { kind: "problem"; message: string };

/**
 * D-23: count what arrived for each lens power and confirm it with
 * POST /api/distributor/allocations/{id}/confirm. Confirming moves the pairs into the
 * distributor's stock and adds their cost to what they owe (A-21, A-60), so it asks once more
 * first. Fewer pairs than sent is allowed and shown to Eyecon (A-41).
 */
export function ConfirmDelivery({
  allocation,
  onCancel,
  onDone,
}: {
  allocation: Allocation;
  onCancel: () => void;
  /** After confirming, or when the server says it was confirmed already. */
  onDone: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [form, setForm] = useState(() => deliveryForm(allocation));
  const [errors, setErrors] = useState<DeliveryErrors>({ lines: [] });
  const [notice, setNotice] = useState<Notice | null>(null);
  const [sending, setSending] = useState(false);
  const fields = useRef<(HTMLInputElement | null)[]>([]);

  function change(index: number, value: string) {
    setForm((current) =>
      current.map((typed, i) => (i === index ? value : typed)),
    );
  }

  function showErrors(found: DeliveryErrors) {
    setErrors(found);
    const first = found.lines.findIndex(Boolean);
    if (first >= 0) fields.current[first]?.focus();
    if (found.form) setNotice({ kind: "problem", message: found.form });
  }

  function check(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const found = validateDelivery(allocation, form);
    if (hasDeliveryErrors(found)) return showErrors(found);
    setErrors({ lines: [] });
    const received = deliveryBody(allocation, form).lines.reduce(
      (sum, line) => sum + line.received_quantity,
      0,
    );
    setNotice({ kind: "confirm", received });
  }

  async function confirm(received: number) {
    setSending(true);
    try {
      await apiRequest(
        `/api/distributor/allocations/${allocation.id}/confirm`,
        {
          method: "POST",
          body: deliveryBody(allocation, form),
        },
      );
      showToast(
        `Delivery confirmed: ${received} ${received === 1 ? "pair" : "pairs"} added`,
      );
      onDone();
    } catch (error) {
      setNotice(null);
      if (error instanceof ApiError && error.code === "validation_failed") {
        showErrors(serverDeliveryErrors(allocation, error.details));
      } else if (error instanceof ApiError && error.code === "conflict") {
        setNotice({ kind: "already" });
      } else if (error instanceof ApiError && error.code === "network_error") {
        setNotice({ kind: "offline" });
      } else {
        showApiError(error);
      }
    } finally {
      setSending(false);
    }
  }

  return (
    <form noValidate onSubmit={check} className="flex flex-col gap-5">
      <div className="flex flex-col gap-1">
        <h2 className="text-title font-semibold">Check the delivery</h2>
        <p className="text-ink-muted">
          Count the pairs in the box for each lens power. Change a number if
          fewer arrived.
        </p>
      </div>

      <ul className="flex flex-col gap-4">
        {allocation.lines.map((line, index) => {
          const missing = errors.lines[index]
            ? 0
            : shortfall(line.quantity, form[index] ?? "");
          return (
            <li
              key={line.lens_power}
              className="flex flex-col gap-1.5 rounded-card border border-border bg-surface p-gutter"
            >
              <Input
                ref={(element) => {
                  fields.current[index] = element;
                }}
                label={`${formatLensPower(line.lens_power)}: pairs that arrived`}
                hint={`Eyecon sent ${line.quantity}`}
                inputMode="numeric"
                autoComplete="off"
                value={form[index] ?? ""}
                onChange={(event) => change(index, event.target.value)}
                error={errors.lines[index]}
              />
              {missing > 0 && (
                <p className="text-label text-warning">
                  {missing} fewer than sent. Eyecon will see this.
                </p>
              )}
            </li>
          );
        })}
      </ul>

      <p className="rounded-card bg-surface-subtle px-4 py-3 text-label text-ink-muted">
        Confirming adds these glasses to your stock, and their cost to what you
        owe Eyecon. Pay by {formatDate(allocation.repayment_due_on)}.
      </p>

      <div className="flex flex-col gap-3">
        <Button type="submit">Confirm delivery</Button>
        <Button variant="tinted" onClick={onCancel}>
          Back to stock
        </Button>
      </div>

      {notice?.kind === "confirm" && (
        <TopModal
          title={`Confirm ${notice.received} ${notice.received === 1 ? "pair" : "pairs"}?`}
          message="You can't change the numbers after you confirm."
          actionLabel="Confirm delivery"
          onAction={() => confirm(notice.received)}
          loading={sending}
          onClose={() => setNotice(null)}
        />
      )}
      {notice?.kind === "offline" && (
        <TopModal
          title="Not confirmed: no connection"
          message="Your numbers are still filled in. Confirm again when you have internet."
          onClose={() => setNotice(null)}
        />
      )}
      {notice?.kind === "already" && (
        <TopModal
          title="Already confirmed"
          message="This delivery was confirmed before with other numbers. Your stock shows what was saved."
          onClose={onDone}
        />
      )}
      {notice?.kind === "problem" && (
        <TopModal
          title="Not confirmed"
          message={notice.message}
          onClose={() => setNotice(null)}
        />
      )}
    </form>
  );
}
