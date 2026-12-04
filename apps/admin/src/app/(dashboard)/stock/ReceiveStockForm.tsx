"use client";

import { useState, type FormEvent } from "react";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { stockedLensPowers } from "@readerops/core/lensPower";
import {
  hasReceiptErrors,
  receiptBody,
  serverReceiptErrors,
  validateReceipt,
  type ReceiptErrors,
  type ReceiptLine,
} from "@/lib/stock";
import { EMPTY_LINE, StockLines } from "./StockLines";

const POWERS = stockedLensPowers();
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

  function changeLines(next: ReceiptLine[], removedIndex?: number) {
    setLines(next);
    if (removedIndex === undefined) return;
    setErrors((current) => ({
      ...current,
      lines: current.lines.filter((_, at) => at !== removedIndex),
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
      <StockLines
        lines={lines}
        errors={errors.lines}
        powers={POWERS}
        onChange={changeLines}
      />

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
