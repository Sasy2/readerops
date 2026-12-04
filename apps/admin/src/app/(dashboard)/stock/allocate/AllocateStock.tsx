"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { todayIso } from "@readerops/core/formatDate";
import { stockedLensPowers } from "@readerops/core/lensPower";
import {
  allocationBody,
  hasAllocationErrors,
  serverAllocationErrors,
  validateAllocation,
  type Allocation,
  type AllocationErrors,
  type AllocationForm,
} from "@/lib/allocations";
import type { Distributor } from "@/lib/distributors";
import { formatPairs, type StockTotalsResponse } from "@/lib/stock";
import { useDistributorOptions } from "@/lib/useDistributorOptions";
import { EMPTY_LINE, StockLines } from "../StockLines";

const POWERS = stockedLensPowers();

/**
 * Loads the distributors and the store's totals, then shows the form. Only active distributors
 * can be chosen: the server refuses a deactivated one.
 */
export function AllocateStock() {
  const options = useDistributorOptions();
  const stock = useApiData<StockTotalsResponse>("/api/admin/stock");
  const error = options.error ?? stock.error;

  if (error) {
    return (
      <ApiDataError
        title="Could not load the form"
        error={error}
        onRetry={() => {
          options.reload();
          stock.reload();
        }}
      />
    );
  }
  if (!options.distributors || !stock.data) return <LoadingState />;

  const active = options.distributors.filter(
    (distributor) => distributor.status === "active",
  );
  if (active.length === 0) {
    return (
      <EmptyState
        title="No active distributors"
        message="Register a distributor before sending stock."
        action={
          <ButtonLink href="/distributors/new">
            Register a distributor
          </ButtonLink>
        }
      />
    );
  }

  const inStore = new Map(
    stock.data.data.map((row) => [row.lens_power, row.store]),
  );
  return (
    <Card>
      <AllocationFormFields distributors={active} inStore={inStore} />
    </Card>
  );
}

/**
 * POST /api/admin/allocations. A line may ask for at most the pairs free in the store; the
 * server says so on that line ("Only 5 pairs of this power are free in the store.").
 */
function AllocationFormFields({
  distributors,
  inStore,
}: {
  distributors: Distributor[];
  inStore: Map<number, number>;
}) {
  const router = useRouter();
  const chosen = useSearchParams().get("distributor") ?? "";
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [form, setForm] = useState<AllocationForm>({
    distributorId: distributors.some((d) => d.id === chosen) ? chosen : "",
    lines: [EMPTY_LINE],
    dueOn: "",
    note: "",
  });
  const [errors, setErrors] = useState<AllocationErrors>({ lines: [] });
  const [saving, setSaving] = useState(false);

  function change(next: Partial<AllocationForm>) {
    setForm((current) => ({ ...current, ...next }));
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const found = validateAllocation(form);
    setErrors(found);
    if (hasAllocationErrors(found)) return;

    setSaving(true);
    try {
      const { data } = await apiRequest<{ data: Allocation }>(
        "/api/admin/allocations",
        { method: "POST", body: allocationBody(form) },
      );
      showToast(
        `${formatPairs(data.total_quantity)} sent to ${data.distributor.full_name}`,
      );
      router.push(chosen ? `/distributors/${chosen}` : "/stock");
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        setErrors(serverAllocationErrors(error.details, form.lines.length));
      } else {
        showApiError(error);
      }
      setSaving(false);
    }
  }

  return (
    <form noValidate onSubmit={submit} className="flex flex-col gap-5">
      <Select
        label="Distributor"
        value={form.distributorId}
        onChange={(event) => change({ distributorId: event.target.value })}
        error={errors.distributorId}
      >
        <option value="">Choose a distributor</option>
        {distributors.map((distributor) => (
          <option key={distributor.id} value={distributor.id}>
            {distributor.full_name}
            {distributor.region ? `, ${distributor.region.name}` : ""}
          </option>
        ))}
      </Select>

      <fieldset className="flex flex-col gap-3">
        <legend className="mb-1 text-label font-semibold">Pairs to send</legend>
        <StockLines
          lines={form.lines}
          errors={errors.lines}
          powers={POWERS}
          describePower={(power) => `${inStore.get(power) ?? 0} in store`}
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

      <Input
        label="Pay by"
        hint="The day they must pay for this stock"
        type="date"
        min={todayIso()}
        value={form.dueOn}
        onChange={(event) => change({ dueOn: event.target.value })}
        error={errors.dueOn}
      />
      <Input
        label="Note (optional)"
        hint="For example the stock request it answers"
        autoComplete="off"
        value={form.note}
        onChange={(event) => change({ note: event.target.value })}
        error={errors.note}
      />
      <Button type="submit" loading={saving}>
        {saving ? "Sending…" : "Send stock"}
      </Button>
    </form>
  );
}
