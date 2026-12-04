"use client";

import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { Card } from "@readerops/ui/Card";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { TopModal } from "@readerops/ui/TopModal";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { customerName, type Referral } from "@/lib/referrals";
import { useDistributorOptions } from "@/lib/useDistributorOptions";
import { ReferralCard } from "../ReferralCard";

/**
 * GET /api/admin/referrals/{id}: the referral, with assign and close while it is open. Every
 * change reloads it from the server, so the page always matches it.
 */
export function ReferralDetail({ id }: { id: string }) {
  const referral = useApiData<{ data: Referral }>(`/api/admin/referrals/${id}`);
  const options = useDistributorOptions();

  if (referral.error) {
    if (
      referral.error instanceof ApiError &&
      referral.error.code === "not_found"
    ) {
      return (
        <EmptyState
          title="Referral not found"
          message="This link does not match any referral."
          action={
            <ButtonLink href="/referrals" variant="tinted">
              All referrals
            </ButtonLink>
          }
        />
      );
    }
    return (
      <ApiDataError
        title="Could not load this referral"
        error={referral.error}
        onRetry={referral.reload}
      />
    );
  }
  if (!referral.data) return <LoadingState title="Loading referral…" />;

  const current = referral.data.data;
  return (
    <>
      <ReferralCard
        referral={current}
        distributors={
          options.distributors?.filter((d) => d.status === "active") ?? []
        }
        distributorsError={options.error}
        onRetryDistributors={options.reload}
        onChanged={referral.reload}
        headingLevel="h2"
      />
      <PersonalData referral={current} onDeleted={referral.reload} />
    </>
  );
}

/**
 * C-09: a customer may ask for their personal data to be deleted
 * (DELETE /api/admin/customers/{id}/personal-data). Only the name and phone go; screenings,
 * sales and referrals stay, so the statistics still count them. It cannot be undone, so it asks
 * first.
 */
function PersonalData({
  referral,
  onDeleted,
}: {
  referral: Referral;
  onDeleted: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [asking, setAsking] = useState(false);
  const [deleting, setDeleting] = useState(false);
  const deleted = !referral.customer.name && !referral.customer.phone;

  async function erase() {
    if (deleting) return;
    setDeleting(true);
    try {
      await apiRequest(
        `/api/admin/customers/${referral.customer.id}/personal-data`,
        { method: "DELETE" },
      );
      showToast("Personal data deleted");
      setAsking(false);
      onDeleted();
    } catch (error) {
      setAsking(false);
      showApiError(error);
    } finally {
      setDeleting(false);
    }
  }

  return (
    <section aria-labelledby="personal-heading" className="flex flex-col gap-3">
      <h2 id="personal-heading" className="text-heading font-semibold">
        Personal data
      </h2>
      <Card className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <p className="max-w-reading text-ink-muted">
          {deleted
            ? "This customer's name and phone number were deleted on their request. Their screenings and referrals are kept without them."
            : "If the customer asks, delete their name and phone number for good. Their screenings and referrals are kept without them."}
        </p>
        {!deleted && (
          <div className="shrink-0 md:w-60">
            <Button variant="danger" onClick={() => setAsking(true)}>
              Delete personal data
            </Button>
          </div>
        )}
      </Card>
      {asking && (
        <TopModal
          title={`Delete ${customerName(referral)}'s personal data?`}
          message="Their name and phone number are removed for good, and the phone number no longer finds them. This cannot be undone."
          actionLabel={deleting ? "Deleting…" : "Delete for good"}
          actionVariant="danger"
          cancelLabel="Keep it"
          onAction={erase}
          onClose={() => setAsking(false)}
          loading={deleting}
        />
      )}
    </section>
  );
}
