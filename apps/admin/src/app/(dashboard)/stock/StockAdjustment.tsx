"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import { LoadingState } from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest, type ApiList } from "@readerops/core/api";
import { stockedLensPowers } from "@readerops/core/lensPower";
import type { HeldStock } from "@/lib/distributors";
import { formatPairs, type StockTotalsResponse } from "@/lib/stock";
import {
  STORE,
  adjustmentRequest,
  hasAdjustmentErrors,
  serverAdjustmentErrors,
  validateAdjustment,
  type AdjustmentErrors,
  type AdjustmentForm,
  type AdjustmentKind,
} from "@/lib/stockAdjustments";
import { useDistributorOptions } from "@/lib/useDistributorOptions";
import { EMPTY_LINE, StockLines } from "./StockLines";

const WORDS = {
  return: {
    sourceLabel: "Returned by",
    textLabel: "Note (optional)",
    textHint: "For example why they gave it back",
    submit: "Record return",
    submitting: "Recording…",
    done: (pairs: string, name: string) =>
      `${pairs} returned to the store from ${name}`,
  },
  "write-off": {
    sourceLabel: "Stock was in",
    textLabel: "Reason",
    textHint: "Lost, broken or stolen, and how",
    submit: "Write off stock",
    submitting: "Writing off…",
    done: (pairs: string, name: string) => `${pairs} written off from ${name}`,
  },
} as const;

/**
 * A-26 return or A-27 write-off. A return comes from a distributor (deactivated ones too); a
 * write-off from Eyecon's store or a distributor. The power options show what the chosen source
 * holds. `?distributor=<id>` chooses them, from their page, and the form returns there.
 */
export function StockAdjustment({ kind }: { kind: AdjustmentKind }) {
  const options = useDistributorOptions();

  if (options.error) {
    return (
      <ApiDataError
        title="Could not load distributors"
        error={options.error}
        onRetry={options.reload}
      />
    );
  }
  if (!options.distributors) return <LoadingState />;
  return (
    <Card>
      <AdjustmentFields kind={kind} distributors={options.distributors} />
    </Card>
  );
}

function AdjustmentFields({
  kind,
  distributors,
}: {
  kind: AdjustmentKind;
  distributors: { id: string; full_name: string; status: string }[];
}) {
  const words = WORDS[kind];
  const router = useRouter();
  const chosen = useSearchParams().get("distributor") ?? "";
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [form, setForm] = useState<AdjustmentForm>({
    source: distributors.some((d) => d.id === chosen) ? chosen : "",
    lines: [EMPTY_LINE],
    text: "",
  });
  const [errors, setErrors] = useState<AdjustmentErrors>({ lines: [] });
  const [saving, setSaving] = useState(false);

  function change(next: Partial<AdjustmentForm>) {
    setForm((current) => ({ ...current, ...next }));
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const found = validateAdjustment(kind, form);
    setErrors(found);
    if (hasAdjustmentErrors(found)) return;

    setSaving(true);
    try {
      const { path, body } = adjustmentRequest(kind, form);
      await apiRequest(path, { method: "POST", body });
      const pairs = form.lines.reduce(
        (sum, line) => sum + Number(line.quantity),
        0,
      );
      const name =
        form.source === STORE
          ? "the store"
          : (distributors.find((d) => d.id === form.source)?.full_name ??
            "them");
      showToast(words.done(formatPairs(pairs), name));
      router.push(chosen ? `/distributors/${chosen}` : "/stock");
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        setErrors(serverAdjustmentErrors(error.details, form.lines.length));
      } else {
        showApiError(error);
      }
      setSaving(false);
    }
  }

  return (
    <form noValidate onSubmit={submit} className="flex flex-col gap-5">
      <Select
        label={words.sourceLabel}
        value={form.source}
        onChange={(event) =>
          change({ source: event.target.value, lines: [EMPTY_LINE] })
        }
        error={errors.source}
      >
        <option value="">Choose</option>
        {kind === "write-off" && (
          <option value={STORE}>Eyecon&apos;s store</option>
        )}
        {distributors.map((distributor) => (
          <option key={distributor.id} value={distributor.id}>
            {distributor.full_name}
            {distributor.status === "deactivated" ? " (deactivated)" : ""}
          </option>
        ))}
      </Select>

      {form.source && (
        <fieldset className="flex flex-col gap-3">
          <legend className="mb-1 text-label font-semibold">Pairs</legend>
          <SourceLines
            // A new source means new holdings: reload them.
            key={form.source}
            source={form.source}
            lines={form.lines}
            errors={errors}
            onChange={(lines, removedIndex) => {
              change({ lines });
              if (removedIndex !== undefined) {
                setErrors((current) => ({
                  ...current,
                  lines: current.lines.filter((_, at) => at !== removedIndex),
                }));
              }
            }}
          />
        </fieldset>
      )}

      <Input
        label={words.textLabel}
        hint={words.textHint}
        autoComplete="off"
        value={form.text}
        onChange={(event) => change({ text: event.target.value })}
        error={errors.note}
      />
      <Button
        type="submit"
        variant={kind === "write-off" ? "danger" : "primary"}
        loading={saving}
      >
        {saving ? words.submitting : words.submit}
      </Button>
    </form>
  );
}

/**
 * The power lines for one source. The store offers every stocked power with its count; a
 * distributor offers only the powers they hold (even one outside today's protocol range).
 */
function SourceLines({
  source,
  lines,
  errors,
  onChange,
}: {
  source: string;
  lines: AdjustmentForm["lines"];
  errors: AdjustmentErrors;
  onChange: (lines: AdjustmentForm["lines"], removedIndex?: number) => void;
}) {
  const store = source === STORE;
  const held = useApiData<StockTotalsResponse | ApiList<HeldStock>>(
    store ? "/api/admin/stock" : `/api/admin/distributors/${source}/stock`,
  );

  if (held.error) {
    return (
      <ApiDataError
        title="Could not load their stock"
        error={held.error}
        onRetry={held.reload}
      />
    );
  }
  if (!held.data) return <LoadingState />;

  const counts = new Map<number, number>(
    store
      ? (held.data as StockTotalsResponse).data.map((row) => [
          row.lens_power,
          row.store,
        ])
      : (held.data as ApiList<HeldStock>).data.map((row) => [
          row.lens_power,
          row.quantity,
        ]),
  );
  const powers = store
    ? stockedLensPowers()
    : [...counts.entries()]
        .filter(([, count]) => count > 0)
        .map(([power]) => power);

  if (powers.length === 0) {
    return (
      <p className="text-ink-muted">
        They hold no stock, so there is nothing to take back.
      </p>
    );
  }
  return (
    <StockLines
      lines={lines}
      errors={errors.lines}
      powers={powers}
      describePower={(power) => `${counts.get(power) ?? 0} held`}
      onChange={onChange}
    />
  );
}
