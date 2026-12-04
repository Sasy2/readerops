"use client";

import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { Card } from "@readerops/ui/Card";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest, type ApiList } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import {
  hasProtocolErrors,
  serverProtocolErrors,
  toBody,
  toForm,
  validateForm,
  versionStatus,
  type ProtocolErrors,
  type ProtocolForm,
  type ProtocolVersion,
} from "@/lib/protocol";
import { useCreateDraft } from "../useCreateDraft";
import { ProtocolFields } from "./ProtocolFields";
import { PublishPanel } from "./PublishPanel";

/**
 * GET /api/admin/protocol-versions/{id}. A draft opens in the editor; a published version is
 * shown read only, because it never changes (A-68), with a way to copy it into a new draft.
 */
export function ProtocolEditor({ id }: { id: string }) {
  const version = useApiData<{ data: ProtocolVersion }>(
    `/api/admin/protocol-versions/${id}`,
  );

  if (version.error) {
    if (
      version.error instanceof ApiError &&
      version.error.code === "not_found"
    ) {
      return (
        <EmptyState
          title="Version not found"
          message="This link does not match any protocol version."
          action={
            <ButtonLink href="/protocol" variant="tinted">
              All versions
            </ButtonLink>
          }
        />
      );
    }
    return (
      <ApiDataError
        title="Could not load this version"
        error={version.error}
        onRetry={version.reload}
      />
    );
  }
  if (!version.data) return <LoadingState title="Loading version…" />;

  const current = version.data.data;
  return current.status === "draft" ? (
    // Keyed by the last save, so a reload after publishing starts from the server's copy.
    <DraftEditor
      key={current.updated_at}
      draft={current}
      onPublished={version.reload}
    />
  ) : (
    <PublishedVersion version={current} />
  );
}

function Heading({
  version,
  detail,
}: {
  version: ProtocolVersion;
  detail: string;
}) {
  const status = versionStatus(version);
  return (
    <div className="flex flex-col gap-1">
      <div className="flex flex-wrap items-center gap-3">
        <h1 className="text-title font-semibold">Version {version.version}</h1>
        <Badge tone={status.tone}>{status.label}</Badge>
      </div>
      <p className="text-ink-muted">{detail}</p>
    </div>
  );
}

/** A published version, read only, with "New draft from this" when no draft is open. */
function PublishedVersion({ version }: { version: ProtocolVersion }) {
  const all = useApiData<ApiList<ProtocolVersion>>(
    "/api/admin/protocol-versions",
  );
  const { createDraft, creating } = useCreateDraft();
  const versions = all.data?.data;
  const openDraft = versions?.some((other) => other.status === "draft");

  return (
    <>
      <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <Heading
          version={version}
          detail={`Published ${formatDate(version.published_at)}. Reviewed by ${version.reviewer_name} on ${formatDate(version.reviewed_on)}. It can never be changed.`}
        />
        {versions && !openDraft && (
          <div className="shrink-0 sm:w-64">
            <Button
              variant="tinted"
              loading={creating}
              onClick={() =>
                createDraft(
                  version,
                  versions.map((v) => v.version),
                )
              }
            >
              {creating ? "Creating…" : "New draft from this"}
            </Button>
          </div>
        )}
      </div>
      <ProtocolFields form={toForm(version)} errors={{}} />
    </>
  );
}

/** Moves focus to the first field with an error, once the errors have rendered. */
function focusFirstError() {
  requestAnimationFrame(() => {
    document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
  });
}

/**
 * A-12: edit a draft. "Save draft" sends the whole version (PUT). Publishing saves unsaved
 * changes first, so what the reviewer approved is exactly what goes live.
 */
function DraftEditor({
  draft,
  onPublished,
}: {
  draft: ProtocolVersion;
  onPublished: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [form, setForm] = useState<ProtocolForm>(() => toForm(draft));
  const [saved, setSaved] = useState(() => JSON.stringify(toForm(draft)));
  const [errors, setErrors] = useState<ProtocolErrors>({});
  const [saving, setSaving] = useState(false);
  const unsaved = JSON.stringify(form) !== saved;

  /** PUT the draft. True when it saved; false (with errors shown) when it did not. */
  async function save(): Promise<boolean> {
    const found = validateForm(form);
    setErrors(found);
    if (hasProtocolErrors(found)) {
      showToast("Some values need fixing before this can be saved.", "warning");
      focusFirstError();
      return false;
    }
    setSaving(true);
    try {
      await apiRequest(`/api/admin/protocol-versions/${draft.id}`, {
        method: "PUT",
        body: toBody(form),
      });
      setSaved(JSON.stringify(form));
      return true;
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        setErrors(serverProtocolErrors(error.details));
        showToast(
          "Some values need fixing before this can be saved.",
          "warning",
        );
        focusFirstError();
      } else {
        showApiError(error);
      }
      return false;
    } finally {
      setSaving(false);
    }
  }

  async function saveDraft() {
    if (saving) return;
    if (await save()) showToast(`Draft ${form.version.trim()} saved`);
  }

  return (
    <>
      <Heading
        version={draft}
        detail="A draft is never used for screening. Save your changes, then publish once a reviewer has checked them."
      />
      <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-section xl:grid-cols-[minmax(0,1fr)_20rem]">
        <ProtocolFields form={form} errors={errors} onChange={setForm} />
        <aside className="flex flex-col gap-section xl:sticky xl:top-section">
          <Card className="flex flex-col gap-3">
            <p
              className={
                unsaved ? "font-semibold text-warning" : "text-ink-muted"
              }
            >
              {unsaved ? "You have unsaved changes." : "All changes saved."}
            </p>
            <Button loading={saving} onClick={saveDraft}>
              {saving ? "Saving…" : "Save draft"}
            </Button>
          </Card>
          <PublishPanel
            draft={draft}
            version={form.version.trim()}
            saveFirst={unsaved ? save : undefined}
            onPublished={onPublished}
          />
        </aside>
      </div>
    </>
  );
}
