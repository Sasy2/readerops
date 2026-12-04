"use client";

import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { ApiError } from "@readerops/core/api";
import type { Region } from "@/lib/regions";
import { RegionForm } from "./RegionForm";

/**
 * Edit one region: GET /api/admin/regions/{id} first, so the form starts from what is saved now
 * and not from a list loaded earlier, where another admin's change could be missing.
 */
export function EditRegion({
  id,
  onSaved,
  onCancel,
}: {
  id: number;
  onSaved: () => void;
  onCancel: () => void;
}) {
  const region = useApiData<{ data: Region }>(`/api/admin/regions/${id}`);

  if (region.error) {
    if (region.error instanceof ApiError && region.error.code === "not_found") {
      return (
        <EmptyState
          title="This region no longer exists"
          message="Reload the list to see the current regions."
          action={
            <Button variant="tinted" onClick={onSaved}>
              Reload regions
            </Button>
          }
        />
      );
    }
    return (
      <ApiDataError
        title="Could not load this region"
        error={region.error}
        onRetry={region.reload}
      />
    );
  }
  if (!region.data) return <LoadingState title="Loading region…" />;

  return (
    <RegionForm
      region={region.data.data}
      onSaved={onSaved}
      onCancel={onCancel}
    />
  );
}
