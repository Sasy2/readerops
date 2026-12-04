"use client";

import { useState, type FormEvent } from "react";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { formatLensPower } from "@readerops/core/lensPower";
import { parseThreshold, type StockTotal } from "@/lib/stock";

/**
 * A-23 and A-24: pairs of each lens power in the store, with distributors and in all, and the
 * alert level for each. "Change" opens the alert level of one power inline, under its row.
 */
export function StockTable({
  rows,
  onSaved,
}: {
  rows: StockTotal[];
  onSaved: () => void;
}) {
  const [editing, setEditing] = useState<number | null>(null);

  return (
    <div className="overflow-x-auto rounded-card border border-border bg-surface">
      <table className="w-full min-w-[34rem] text-left tabular-nums">
        <caption className="sr-only">
          Pairs of each lens power, and the alert level for distributors
        </caption>
        <thead className="border-b border-border text-label text-ink-muted">
          <tr>
            <th scope="col" className="px-4 py-3 font-semibold">
              Power
            </th>
            <th scope="col" className="px-4 py-3 text-right font-semibold">
              In the store
            </th>
            <th scope="col" className="px-4 py-3 text-right font-semibold">
              With distributors
            </th>
            <th scope="col" className="px-4 py-3 text-right font-semibold">
              In all
            </th>
            <th scope="col" className="px-4 py-3 font-semibold">
              Alert below
            </th>
          </tr>
        </thead>
        <tbody className="divide-y divide-border">
          {rows.map((row) => (
            <PowerRow
              key={row.lens_power}
              row={row}
              editing={editing === row.lens_power}
              onEdit={() => setEditing(row.lens_power)}
              onDone={(saved) => {
                setEditing(null);
                if (saved) onSaved();
              }}
            />
          ))}
        </tbody>
      </table>
    </div>
  );
}

function PowerRow({
  row,
  editing,
  onEdit,
  onDone,
}: {
  row: StockTotal;
  editing: boolean;
  onEdit: () => void;
  onDone: (saved: boolean) => void;
}) {
  const power = formatLensPower(row.lens_power);

  return (
    <>
      <tr>
        <th scope="row" className="px-4 py-2 font-semibold">
          {power}
        </th>
        <td className="px-4 py-2 text-right">{row.store}</td>
        <td className="px-4 py-2 text-right">{row.distributors}</td>
        <td className="px-4 py-2 text-right font-semibold">{row.total}</td>
        <td className="px-4 py-1">
          <div className="flex items-center justify-between gap-3">
            <span
              className={
                row.low_stock_threshold === null ? "text-ink-muted" : ""
              }
            >
              {row.low_stock_threshold === null
                ? "No alert"
                : `${row.low_stock_threshold} pairs`}
            </span>
            {!editing && (
              <button
                type="button"
                onClick={onEdit}
                className="min-h-touch rounded-pill px-4 text-label font-semibold text-accent hover:bg-accent-tint"
              >
                Change<span className="sr-only"> alert for {power}</span>
              </button>
            )}
          </div>
        </td>
      </tr>
      {editing && (
        <tr className="bg-surface-subtle">
          <td colSpan={5} className="px-4 py-4">
            <ThresholdForm row={row} power={power} onDone={onDone} />
          </td>
        </tr>
      )}
    </>
  );
}

/** PUT /api/admin/stock/thresholds for one power. An empty field turns its alert off. */
function ThresholdForm({
  row,
  power,
  onDone,
}: {
  row: StockTotal;
  power: string;
  onDone: (saved: boolean) => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [text, setText] = useState(row.low_stock_threshold?.toString() ?? "");
  const [error, setError] = useState<string>();
  const [saving, setSaving] = useState(false);

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const parsed = parseThreshold(text);
    if ("error" in parsed) return setError(parsed.error);

    setSaving(true);
    try {
      await apiRequest("/api/admin/stock/thresholds", {
        method: "PUT",
        body: { lens_power: row.lens_power, low_stock_threshold: parsed.value },
      });
      showToast(
        parsed.value === null
          ? `Alert turned off for ${power}`
          : `Alert for ${power} set to ${parsed.value} pairs`,
      );
      onDone(true);
    } catch (failure) {
      if (failure instanceof ApiError && failure.code === "validation_failed") {
        setError(failure.details?.low_stock_threshold?.[0] ?? failure.message);
      } else {
        showApiError(failure);
      }
      setSaving(false);
    }
  }

  return (
    <form
      noValidate
      onSubmit={save}
      className="flex flex-col gap-4 md:flex-row md:items-end"
    >
      <div className="md:w-72">
        <Input
          autoFocus
          label={`Alert level for ${power}`}
          hint="Warn when a distributor has fewer pairs. Leave empty for no alert."
          inputMode="numeric"
          value={text}
          onChange={(event) => setText(event.target.value)}
          error={error}
        />
      </div>
      <div className="flex gap-3 md:w-80">
        <Button type="submit" variant="tinted" loading={saving}>
          {saving ? "Saving…" : "Save alert"}
        </Button>
        <Button variant="tinted" onClick={() => onDone(false)}>
          Cancel
        </Button>
      </div>
    </form>
  );
}
