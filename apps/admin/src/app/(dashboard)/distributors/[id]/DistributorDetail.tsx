"use client";

import { Pencil } from "lucide-react";
import { useState, type ReactNode } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { Card } from "@readerops/ui/Card";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { ApiError } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { distributorStatus, type Distributor } from "@/lib/distributors";
import { AllocationsList } from "../../stock/AllocationsList";
import { CreditSection } from "./CreditSection";
import { DistributorActions } from "./DistributorActions";
import { HeldStockList } from "./HeldStockList";
import { PlaceForm } from "./PlaceForm";
import { Panel } from "@/components/admin/Page";

/**
 * GET /api/admin/distributors/{id}: who they are, where they work, the stock they hold, the
 * stock sent to them (#96), what they owe (#98), and the actions that control their access (#93).
 * Every change reloads the distributor from the server, so the page always matches it.
 */
export function DistributorDetail({ id }: { id: string }) {
  const distributor = useApiData<{ data: Distributor }>(
    `/api/admin/distributors/${id}`,
  );

  if (distributor.error) {
    if (
      distributor.error instanceof ApiError &&
      distributor.error.code === "not_found"
    ) {
      return (
        <EmptyState
          title="Distributor not found"
          message="This link does not match any distributor."
          action={
            <ButtonLink href="/distributors" variant="tinted">
              All distributors
            </ButtonLink>
          }
        />
      );
    }
    return (
      <ApiDataError
        title="Could not load this distributor"
        error={distributor.error}
        onRetry={distributor.reload}
      />
    );
  }
  if (!distributor.data) return <LoadingState title="Loading distributor…" />;

  const person = distributor.data.data;
  const status = distributorStatus(person);

  return (
    <>
      <div className="flex items-start gap-4 pt-2">
        <span
          aria-hidden="true"
          className="flex size-14 shrink-0 items-center justify-center rounded-card bg-accent text-heading font-semibold text-surface"
        >
          {initials(person.full_name)}
        </span>
        <div className="flex flex-col gap-1">
          <div className="flex flex-wrap items-center gap-3">
            <h1 className="text-[2rem] leading-tight font-semibold tracking-[-0.025em]">
              {person.full_name}
            </h1>
            <Badge tone={status.tone}>{status.label}</Badge>
          </div>
          <p className="text-ink-muted">
            {person.phone ?? "Signs in with an email address"}
          </p>
        </div>
      </div>

      <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-section xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div className="flex flex-col gap-section">
          <Details distributor={person} onSaved={distributor.reload} />
          <HeldStockList distributorId={person.id} />
          <Panel
            id="sent-heading"
            title="Stock sent"
            description="Newest first. Not confirmed means they have not said it arrived."
            action={
              person.status === "active" && (
                <div className="sm:w-48">
                  <ButtonLink
                    href={`/stock/allocate?distributor=${person.id}`}
                    variant="tinted"
                  >
                    Send stock
                  </ButtonLink>
                </div>
              )
            }
          >
            <AllocationsList distributorId={person.id} />
          </Panel>
          <CreditSection distributorId={person.id} name={person.full_name} />
        </div>
        <DistributorActions
          distributor={person}
          onChanged={distributor.reload}
        />
      </div>
    </>
  );
}

/** The facts an admin checks first, with "Change" for the region and community (A-07). */
function Details({
  distributor,
  onSaved,
}: {
  distributor: Distributor;
  onSaved: () => void;
}) {
  const [editing, setEditing] = useState(false);

  return (
    <section aria-labelledby="details-heading" className="flex flex-col gap-3">
      <h2 id="details-heading" className="text-heading font-semibold">
        Details
      </h2>
      <Card className="flex flex-col gap-4">
        {editing ? (
          <PlaceForm
            distributor={distributor}
            onDone={(saved) => {
              setEditing(false);
              if (saved) onSaved();
            }}
          />
        ) : (
          <div className="flex items-start justify-between gap-3">
            <dl className="grid flex-1 gap-x-6 gap-y-3 sm:grid-cols-2">
              <Fact term="Region">
                {distributor.region?.name ?? (
                  <span className="text-ink-muted">Not set</span>
                )}
              </Fact>
              <Fact term="Community">
                {distributor.community ?? (
                  <span className="text-ink-muted">Not set</span>
                )}
              </Fact>
            </dl>
            <button
              type="button"
              onClick={() => setEditing(true)}
              className="flex min-h-touch shrink-0 items-center gap-2 rounded-pill px-4 text-label font-semibold text-accent hover:bg-accent-tint"
            >
              <Pencil aria-hidden="true" className="size-4" />
              Change<span className="sr-only"> region and community</span>
            </button>
          </div>
        )}
        <dl className="grid gap-x-6 gap-y-3 border-t border-border pt-4 sm:grid-cols-2">
          <Fact term="Registered">{formatDate(distributor.created_at)}</Fact>
          <Fact term="Last active">
            {formatDate(distributor.last_activity_at) || (
              <span className="text-ink-muted">Not yet</span>
            )}
          </Fact>
        </dl>
      </Card>
    </section>
  );
}

function Fact({ term, children }: { term: string; children: ReactNode }) {
  return (
    <div className="flex flex-col gap-0.5">
      <dt className="text-label text-ink-muted">{term}</dt>
      <dd className="font-semibold">{children}</dd>
    </div>
  );
}

/** Up to two initials for the distributor's tile. */
function initials(name: string): string {
  const parts = name.trim().split(/\s+/);
  return ((parts[0]?.[0] ?? "") + (parts[1]?.[0] ?? "")).toUpperCase();
}
