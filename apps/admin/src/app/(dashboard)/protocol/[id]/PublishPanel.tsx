"use client";

import { useState, type FormEvent } from "react";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { TopModal } from "@readerops/ui/TopModal";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { todayIso } from "@readerops/core/formatDate";
import {
  validatePublish,
  type ProtocolVersion,
  type PublishErrors,
} from "@/lib/protocol";

/**
 * A-68: publish a draft with who reviewed it and when (POST …/publish). Without a reviewer it
 * is blocked here as well as on the server. A confirmation says what publishing does: every
 * screening switches to it at once and it can never be changed.
 */
export function PublishPanel({
  draft,
  version,
  saveFirst,
  onPublished,
}: {
  draft: ProtocolVersion;
  /** The version number as typed, for the confirmation. */
  version: string;
  /** Saves unsaved changes; absent when there are none. */
  saveFirst?: () => Promise<boolean>;
  onPublished: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [reviewerName, setReviewerName] = useState("");
  const [reviewedOn, setReviewedOn] = useState("");
  const [errors, setErrors] = useState<PublishErrors>({});
  const [confirming, setConfirming] = useState(false);
  const [publishing, setPublishing] = useState(false);

  function ask(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const found = validatePublish(reviewerName, reviewedOn, todayIso());
    setErrors(found);
    if (!found.reviewerName && !found.reviewedOn) setConfirming(true);
  }

  async function publish() {
    if (publishing) return;
    setPublishing(true);
    if (saveFirst && !(await saveFirst())) {
      setPublishing(false);
      setConfirming(false);
      return;
    }
    try {
      await apiRequest(`/api/admin/protocol-versions/${draft.id}/publish`, {
        method: "POST",
        body: { reviewer_name: reviewerName.trim(), reviewed_on: reviewedOn },
      });
      showToast(`Version ${version} published. Every screening uses it now.`);
      onPublished();
    } catch (error) {
      setConfirming(false);
      if (error instanceof ApiError && error.code === "validation_failed") {
        setErrors({
          reviewerName: error.details?.reviewer_name?.[0],
          reviewedOn: error.details?.reviewed_on?.[0],
        });
      } else {
        showApiError(error);
        // 409: someone else published it meanwhile; show the server's copy.
        if (error instanceof ApiError && error.code === "conflict")
          onPublished();
      }
    } finally {
      setPublishing(false);
    }
  }

  return (
    <section aria-labelledby="publish-heading" className="flex flex-col gap-3">
      <h2 id="publish-heading" className="text-heading font-semibold">
        Publish
      </h2>
      <Card>
        <form noValidate onSubmit={ask} className="flex flex-col gap-5">
          <Input
            label="Reviewed by"
            hint="For example the vision science advisor"
            autoComplete="off"
            value={reviewerName}
            onChange={(event) => setReviewerName(event.target.value)}
            error={errors.reviewerName}
          />
          <Input
            label="Reviewed on"
            type="date"
            max={todayIso()}
            value={reviewedOn}
            onChange={(event) => setReviewedOn(event.target.value)}
            error={errors.reviewedOn}
          />
          <Button type="submit" variant="tinted">
            Publish version
          </Button>
        </form>
      </Card>
      {confirming && (
        <TopModal
          title={`Publish version ${version}?`}
          message={`Every screening uses it from now on, and it can never be changed.${saveFirst ? " Your unsaved changes are saved first." : ""}`}
          actionLabel={publishing ? "Publishing…" : "Publish"}
          onAction={publish}
          onClose={() => setConfirming(false)}
          loading={publishing}
        />
      )}
    </section>
  );
}
