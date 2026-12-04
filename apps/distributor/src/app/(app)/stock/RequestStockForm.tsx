"use client";

import { useRef, useState, type FormEvent } from "react";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { formatLensPower, stockedLensPowers } from "@readerops/core/lensPower";
import {
  serverStockRequestErrors,
  stockRequestBody,
  validateStockRequest,
  type StockRequestErrors,
} from "@/lib/stockRequest";

const POWERS = stockedLensPowers();

/**
 * D-24: ask Eyecon for more pairs of one lens power (POST /api/distributor/stock-requests).
 * Nothing moves yet: an admin sees the request and sends stock separately. Sending needs the
 * internet; the offline queue (#107) does not cover requests.
 */
export function RequestStockForm({ onSent }: { onSent: () => void }) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [power, setPower] = useState("");
  const [quantity, setQuantity] = useState("");
  const [note, setNote] = useState("");
  const [errors, setErrors] = useState<StockRequestErrors>({});
  const [sending, setSending] = useState(false);
  const powerField = useRef<HTMLSelectElement>(null);
  const quantityField = useRef<HTMLInputElement>(null);
  const noteField = useRef<HTMLInputElement>(null);

  function focusFirstError(found: StockRequestErrors) {
    if (found.power) powerField.current?.focus();
    else if (found.quantity) quantityField.current?.focus();
    else if (found.note) noteField.current?.focus();
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (sending) return;
    const found = validateStockRequest(power, quantity, note);
    setErrors(found);
    if (found.power || found.quantity || found.note) {
      return focusFirstError(found);
    }

    setSending(true);
    try {
      await apiRequest("/api/distributor/stock-requests", {
        method: "POST",
        body: stockRequestBody(power, quantity, note),
      });
      showToast(
        `Request sent: ${quantity.trim()} pairs of ${formatLensPower(Number(power))}`,
      );
      setPower("");
      setQuantity("");
      setNote("");
      onSent();
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        const fromServer = serverStockRequestErrors(error.details);
        setErrors(fromServer);
        focusFirstError(fromServer);
      } else {
        showApiError(error);
      }
    } finally {
      setSending(false);
    }
  }

  return (
    <section aria-labelledby="request-heading" className="flex flex-col gap-3">
      <div className="flex flex-col gap-1">
        <h2 id="request-heading" className="text-heading font-semibold">
          Ask for more glasses
        </h2>
        <p className="text-ink-muted">
          Eyecon sees your request and sends them.
        </p>
      </div>
      <Card>
        <form noValidate onSubmit={submit} className="flex flex-col gap-5">
          <div className="grid grid-cols-2 gap-3">
            <Select
              ref={powerField}
              label="Lens power"
              value={power}
              onChange={(event) => setPower(event.target.value)}
              error={errors.power}
            >
              <option value="">Choose</option>
              {POWERS.map((option) => (
                <option key={option} value={String(option)}>
                  {formatLensPower(option)}
                </option>
              ))}
            </Select>
            <Input
              ref={quantityField}
              label="Pairs"
              inputMode="numeric"
              value={quantity}
              onChange={(event) => setQuantity(event.target.value)}
              error={errors.quantity}
            />
          </div>
          <Input
            ref={noteField}
            label="Note (optional)"
            hint="For example why you need more"
            autoComplete="off"
            value={note}
            onChange={(event) => setNote(event.target.value)}
            error={errors.note}
          />
          <Button type="submit" loading={sending}>
            {sending ? "Sending…" : "Send request"}
          </Button>
        </form>
      </Card>
    </section>
  );
}
