"use client";

import { useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { LoadingState } from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest, type ApiList } from "@readerops/core/api";
import { validatePlace, type Distributor } from "@/lib/distributors";
import type { Region } from "@/lib/regions";
import { RegionSelect } from "../RegionSelect";

/**
 * A-07: move a distributor to another region or community
 * (PATCH /api/admin/distributors/{id}). `onDone(true)` after a save, `onDone(false)` on Cancel.
 */
export function PlaceForm({
  distributor,
  onDone,
}: {
  distributor: Distributor;
  onDone: (saved: boolean) => void;
}) {
  const regions = useApiData<ApiList<Region>>("/api/admin/regions");
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [regionId, setRegionId] = useState(
    distributor.region ? String(distributor.region.id) : "",
  );
  const [community, setCommunity] = useState(distributor.community ?? "");
  const [errors, setErrors] = useState<ReturnType<typeof validatePlace>>({});
  const [saving, setSaving] = useState(false);

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const found = validatePlace(regionId, community);
    setErrors(found);
    if (found.regionId || found.community) return;

    setSaving(true);
    try {
      await apiRequest(`/api/admin/distributors/${distributor.id}`, {
        method: "PATCH",
        body: { region_id: Number(regionId), community: community.trim() },
      });
      showToast(`${distributor.full_name} moved`);
      onDone(true);
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        setErrors({
          regionId: error.details?.region_id?.[0],
          community: error.details?.community?.[0],
        });
      } else {
        showApiError(error);
      }
      setSaving(false);
    }
  }

  if (regions.error) {
    return (
      <ApiDataError
        title="Could not load regions"
        error={regions.error}
        onRetry={regions.reload}
      />
    );
  }
  if (!regions.data) return <LoadingState />;

  return (
    <form noValidate onSubmit={save} className="flex flex-col gap-5">
      <div className="grid gap-5 sm:grid-cols-2">
        <RegionSelect
          regions={regions.data.data}
          value={regionId}
          onChange={setRegionId}
          error={errors.regionId}
        />
        <Input
          label="Community"
          hint="The town or village they serve"
          autoComplete="off"
          value={community}
          onChange={(event) => setCommunity(event.target.value)}
          error={errors.community}
        />
      </div>
      <div className="flex gap-3 sm:w-96">
        <Button type="submit" variant="tinted" loading={saving}>
          {saving ? "Saving…" : "Save changes"}
        </Button>
        <Button variant="tinted" onClick={() => onDone(false)}>
          Cancel
        </Button>
      </div>
    </form>
  );
}
