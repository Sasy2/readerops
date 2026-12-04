"use client";

import { Pencil } from "lucide-react";
import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiList } from "@readerops/core/api";
import type { Region } from "@/lib/regions";
import { EditRegion } from "./EditRegion";
import { RegionForm } from "./RegionForm";
import { Panel } from "@/components/admin/Page";

/**
 * The region list (GET /api/admin/regions, sorted by name) with "Add a region" beside it. Edit
 * loads that region fresh and opens the same form inside its row. Every save reloads the list.
 */
export function Regions() {
  const regions = useApiData<ApiList<Region>>("/api/admin/regions");
  const [editing, setEditing] = useState<number | null>(null);

  function saved() {
    setEditing(null);
    regions.reload();
  }

  return (
    <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-section lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
      <Panel
        id="list-heading"
        title="All regions"
        description="To move a distributor to another region, open them in Distributors and choose Change."
        count={regions.data?.data.length}
      >
        {regions.data ? (
          regions.data.data.length === 0 ? (
            <EmptyState
              title="No regions yet"
              message="Add the first region with the form."
            />
          ) : (
            <ul
              aria-busy={regions.loading || undefined}
              className="flex flex-col gap-2"
            >
              {regions.data.data.map((region) => (
                <li
                  key={region.id}
                  className="rounded-card bg-surface/70 px-4 py-2"
                >
                  {editing === region.id ? (
                    <EditRegion
                      id={region.id}
                      onSaved={saved}
                      onCancel={() => setEditing(null)}
                    />
                  ) : (
                    <div className="flex items-start justify-between gap-3">
                      <div className="flex min-w-0 flex-col gap-0.5 py-2">
                        <p className="font-semibold">{region.name}</p>
                        <p className="text-label break-words text-ink-muted">
                          {region.description || "No description"}
                        </p>
                      </div>
                      <button
                        type="button"
                        onClick={() => setEditing(region.id)}
                        className="flex min-h-touch shrink-0 items-center gap-2 rounded-control px-4 text-label font-semibold text-accent hover:bg-accent-tint"
                      >
                        <Pencil aria-hidden="true" className="size-4" />
                        Edit<span className="sr-only"> {region.name}</span>
                      </button>
                    </div>
                  )}
                </li>
              ))}
            </ul>
          )
        ) : regions.error ? (
          <ApiDataError
            title="Could not load regions"
            error={regions.error}
            onRetry={regions.reload}
          />
        ) : (
          <LoadingState title="Loading regions…" />
        )}
      </Panel>

      <Panel id="add-heading" title="Add a region">
        <RegionForm onSaved={saved} />
      </Panel>
    </div>
  );
}
