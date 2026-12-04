"use client";

import Link from "next/link";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { AlertIcon } from "@readerops/ui/icons";
import type { ApiList } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { versionStatus, type ProtocolVersion } from "@/lib/protocol";
import { useCreateDraft } from "./useCreateDraft";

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
      <section aria-labelledby="active-heading" className="flex flex-col gap-3">
        <h2 id="active-heading" className="text-heading font-semibold">
          In use now
        </h2>
        {active ? (
          <Card className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex flex-col gap-1">
              <p className="text-display font-semibold tabular-nums">
                {active.version}
              </p>
              <p className="text-ink-muted">
                Published {formatDate(active.published_at)}. Reviewed by{" "}
                {active.reviewer_name} on {formatDate(active.reviewed_on)}.
              </p>
            </div>
            <div className="sm:w-48">
              <Link
                href={`/protocol/${active.id}`}
                className="flex min-h-touch items-center justify-center rounded-pill px-4 font-semibold text-accent hover:bg-accent-tint"
              >
                See its values
              </Link>
            </div>
          </Card>
        ) : (
          <p className="flex items-start gap-3 rounded-card border border-warning bg-warning-tint px-4 py-3 text-warning">
            <AlertIcon aria-hidden="true" className="mt-0.5 size-5 shrink-0" />
            No version is published, so distributors cannot screen yet. Open the
            draft, have it reviewed, then publish it.
          </p>
        )}
      </section>

      <section
        aria-labelledby="history-heading"
        className="flex flex-col gap-3"
      >
        <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
          <div className="flex flex-col gap-1">
            <h2 id="history-heading" className="text-heading font-semibold">
              All versions
            </h2>
            <p className="text-ink-muted">
              Newest first. Published versions never change.
            </p>
          </div>
          {!openDraft && (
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
          )}
        </div>
        <ul className="divide-y divide-border rounded-card border border-border bg-surface">
          {versions.map((version) => {
            const status = versionStatus(version);
            return (
              <li key={version.id}>
                <Link
                  href={`/protocol/${version.id}`}
                  className="flex min-h-touch flex-col gap-1 px-4 py-3 hover:bg-surface-subtle sm:flex-row sm:items-center sm:gap-4"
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
      </section>
    </>
  );
}
