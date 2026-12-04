"use client";

import { Plus, Trash2 } from "lucide-react";
import { useState, type FormEvent } from "react";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { formatLensPower, stockedLensPowers } from "@readerops/core/lensPower";
import {
  hasReceiptErrors,
  receiptBody,
  serverReceiptErrors,
  validateReceipt,
  type ReceiptErrors,
  type ReceiptLine,
} from "@/lib/stock";

const POWERS = stockedLensPowers();
const EMPTY_LINE: ReceiptLine = { power: "", quantity: "" };
const NO_ERRORS: ReceiptErrors = { lines: [] };

/**
 * A-18: record a delivery to Eyecon's store, POST /api/admin/stock/receipts. One line per lens
 * power; the server adds all lines or none, so a mistake on one line saves nothing.
 */
export function ReceiveStockForm({ onReceived }: { onReceived: () => void }) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [lines, setLines] = useState<ReceiptLine[]>([EMPTY_LINE]);
  const [note, setNote] = useState("");
  const [errors, setErrors] = useState<ReceiptErrors>(NO_ERRORS);
  const [saving, setSaving] = useState(false);

  function changeLine(index: number, change: Partial<ReceiptLine>) {
    setLines((current) =>
      current.map((line, at) => (at === index ? { ...line, ...change } : line)),
    );
  }

  function removeLine(index: number) {
    setLines((current) => current.filter((_, at) => at !== index));
    setErrors((current) => ({
      ...current,
      lines: current.lines.filter((_, at) => at !== index),
    }));
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const found = validateReceipt(lines, note);
    setErrors(found);
    if (hasReceiptErrors(found)) return;

    setSaving(true);
    try {
      await apiRequest("/api/admin/stock/receipts", {
        method: "POST",
        body: receiptBody(lines, note),
      });
      const total = lines.reduce((sum, line) => sum + Number(line.quantity), 0);
      showToast(`Delivery recorded: ${total.toLocaleString("en-GH")} pairs`);
      setLines([EMPTY_LINE]);
      setNote("");
      setErrors(NO_ERRORS);
      onReceived();
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        setErrors(serverReceiptErrors(error.details, lines.length));
      } else {
        showApiError(error);
      }
    } finally {
      setSaving(false);
    }
  }

  return (
    <form noValidate onSubmit={submit} className="flex flex-col gap-5">
      <ul className="flex flex-col gap-4">
        {lines.map((line, index) => (
          <li
            // Lines have no id; index keys are safe because every field is controlled by `lines`.
            key={index}
            className="grid grid-cols-[1fr_1fr_auto] items-start gap-3"
          >
            <Select
              label={`Power, line ${index + 1}`}
              value={line.power}
              onChange={(event) =>
                changeLine(index, { power: event.target.value })
              }
              error={errors.lines[index]?.power}
            >
              <option value="">Choose</option>
              {POWERS.map((power) => (
                <option key={power} value={String(power)}>
                  {formatLensPower(power)}
                </option>
              ))}
            </Select>
            <Input
              label={`Pairs, line ${index + 1}`}
              inputMode="numeric"
              value={line.quantity}
              onChange={(event) =>
                changeLine(index, { quantity: event.target.value })
              }
              error={errors.lines[index]?.quantity}
            />
            {lines.length > 1 ? (
              <button
                type="button"
                onClick={() => removeLine(index)}
                className="mt-7 flex size-12 items-center justify-center rounded-pill text-ink-muted hover:bg-surface-hover"
              >
                <Trash2 aria-hidden="true" className="size-5" />
                <span className="sr-only">Remove line {index + 1}</span>
              </button>
            ) : (
              <span className="size-12" />
            )}
          </li>
        ))}
      </ul>

      {lines.length < POWERS.length && (
        <Button
          variant="tinted"
          icon={<Plus className="size-5" />}
          onClick={() => setLines((current) => [...current, EMPTY_LINE])}
        >
          Add another power
        </Button>
      )}

      <Input
        label="Note (optional)"
        hint="For example the supplier's delivery number"
        autoComplete="off"
        value={note}
        onChange={(event) => setNote(event.target.value)}
        error={errors.note}
      />

      <Button type="submit" loading={saving}>
        {saving ? "Recording…" : "Record delivery"}
      </Button>
    </form>
  );
}
