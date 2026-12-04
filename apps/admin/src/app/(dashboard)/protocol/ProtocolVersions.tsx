"use client";

import Link from "next/link";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { AlertIcon } from "@readerops/ui/icons";
import type { ApiList } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { versionStatus, type ProtocolVersion } from "@/lib/protocol";
import { useCreateDraft } from "./useCreateDraft";
import { Panel } from "@/components/admin/Page";

/**
 * GET /api/admin/protocol-versions, newest first. The active version is called out on top (A-13),
 * then the whole history (A-14). A new draft copies the active version, or the newest one when
 * nothing is published yet.
 */
export function ProtocolVersions() {
  const list = useApiData<ApiList<ProtocolVersion>>(
    "/api/admin/protocol-versions",
  );
  const { createDraft, creating } = useCreateDraft();

  if (list.error) {
    return (
      <ApiDataError
        title="Could not load protocol versions"
        error={list.error}
        onRetry={list.reload}
      />
    );
  }
  if (!list.data) return <LoadingState title="Loading versions…" />;

  const versions = list.data.data;
  if (versions.length === 0) {
    return (
      <EmptyState
        title="No protocol versions yet"
        message="The first version (1.0.0) is added on the server. Ask the developer to add it."
      />
    );
  }

  const active = versions.find((version) => version.is_active);
  const source = active ?? versions[0];
  const openDraft = versions.find((version) => version.status === "draft");

  return (
    <>
      {active ? (
        <section
          aria-labelledby="active-heading"
          className="flex flex-col gap-5 rounded-sheet bg-accent-deep p-6 text-surface sm:flex-row sm:items-end sm:justify-between sm:p-8"
        >
          <div className="flex flex-col gap-2">
            <h2 id="active-heading" className="text-body text-surface/80">
              In use now
            </h2>
            <p className="text-[3.5rem] leading-none font-semibold tracking-[-0.03em] tabular-nums">
              {active.version}
            </p>
            <p className="max-w-reading text-surface/80">
              Published {formatDate(active.published_at)}. Reviewed by{" "}
              {active.reviewer_name} on {formatDate(active.reviewed_on)}.
            </p>
          </div>
          <Link
            href={`/protocol/${active.id}`}
            className="flex min-h-touch shrink-0 items-center justify-center rounded-control bg-surface px-6 font-semibold text-accent-deep transition-colors hover:bg-accent-tint focus-visible:outline-surface"
          >
            See its values
          </Link>
        </section>
      ) : (
        <p className="flex items-start gap-3 rounded-sheet bg-warning-tint px-5 py-4 text-warning">
          <AlertIcon aria-hidden="true" className="mt-0.5 size-5 shrink-0" />
          No version is published, so distributors cannot screen yet. Open the
          draft, have it reviewed, then publish it.
        </p>
      )}

      <Panel
        id="history-heading"
        title="All versions"
        description="Newest first. Published versions never change."
        count={versions.length}
        action={
          !openDraft && (
            <div className="sm:w-64">
              <Button
                variant="tinted"
                loading={creating}
                onClick={() =>
                  createDraft(
                    source,
                    versions.map((version) => version.version),
                  )
                }
              >
                {creating ? "Creating…" : `New draft from ${source.version}`}
              </Button>
            </div>
          )
        }
      >
        <ul className="flex flex-col gap-2">
          {versions.map((version) => {
            const status = versionStatus(version);
            return (
              <li key={version.id}>
                <Link
                  href={`/protocol/${version.id}`}
                  className="flex min-h-touch flex-col gap-1 rounded-card bg-surface/70 px-4 py-3 transition-colors hover:bg-accent-tint sm:flex-row sm:items-center sm:gap-4"
                >
                  <span className="flex items-center gap-3">
                    <span className="w-16 font-semibold text-accent tabular-nums">
                      {version.version}
                    </span>
                    <Badge tone={status.tone}>{status.label}</Badge>
                  </span>
                  <span className="text-label text-ink-muted sm:ml-auto">
                    {version.status === "published"
                      ? `Published ${formatDate(version.published_at)}, reviewed by ${version.reviewer_name}`
                      : `Draft, last saved ${formatDate(version.updated_at)}`}
                  </span>
                </Link>
              </li>
            );
          })}
        </ul>
      </Panel>
    </>
  );
}
