"use client";

import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { LoadingState } from "@readerops/ui/StateMessage";
import { TopModal } from "@readerops/ui/TopModal";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { apiRequest, type ApiList } from "@readerops/core/api";
import { adminStatus, type Admin } from "@/lib/admins";
import { InviteAdminForm } from "./InviteAdminForm";

/**
 * A-52, A-53: who has admin access (GET /api/admin/admins, newest first), Remove for everyone but
 * yourself, and the invite form. An invite or a removal reloads the list.
 */
export function AdminsSection() {
  const admins = useApiData<ApiList<Admin>>("/api/admin/admins");

  return (
    <section aria-labelledby="admins-heading" className="flex flex-col gap-3">
      <div className="flex flex-col gap-1">
        <h2 id="admins-heading" className="text-heading font-semibold">
          Admins
        </h2>
        <p className="text-ink-muted">
          Admins can manage distributors, stock, the screening protocol and
          payouts.
        </p>
      </div>
      {admins.error ? (
        <ApiDataError
          title="Could not load admins"
          error={admins.error}
          onRetry={admins.reload}
        />
      ) : !admins.data ? (
        <LoadingState />
      ) : (
        <ul
          aria-busy={admins.loading || undefined}
          className="divide-y divide-border rounded-card border border-border bg-surface"
        >
          {admins.data.data.map((admin) => (
            <AdminRow key={admin.id} admin={admin} onRemoved={admins.reload} />
          ))}
        </ul>
      )}
      <Card className="flex flex-col gap-4">
        <h3 className="font-semibold">Invite an admin</h3>
        <InviteAdminForm onInvited={admins.reload} />
      </Card>
    </section>
  );
}

/** DELETE /api/admin/admins/{id}: their access ends at once, even mid-session. Confirmed first. */
function AdminRow({
  admin,
  onRemoved,
}: {
  admin: Admin;
  onRemoved: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [confirming, setConfirming] = useState(false);
  const [removing, setRemoving] = useState(false);
  const status = adminStatus(admin);

  async function remove() {
    if (removing) return;
    setRemoving(true);
    try {
      await apiRequest(`/api/admin/admins/${admin.id}`, { method: "DELETE" });
      showToast(`${admin.full_name} removed`);
      setConfirming(false);
      onRemoved();
    } catch (error) {
      showApiError(error);
      setRemoving(false);
    }
  }

  return (
    <li className="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
      <div className="flex min-w-0 flex-col">
        <p className="flex flex-wrap items-center gap-2 font-semibold">
          {admin.full_name}
          {admin.is_me && (
            <span className="text-label text-ink-muted">(you)</span>
          )}
          <Badge tone={status.tone}>{status.label}</Badge>
        </p>
        <p className="text-label break-all text-ink-muted">
          {admin.email ?? "No email address"}
        </p>
      </div>
      {!admin.is_me && (
        <div className="sm:w-36">
          <Button variant="tinted" onClick={() => setConfirming(true)}>
            Remove<span className="sr-only"> {admin.full_name}</span>
          </Button>
        </div>
      )}
      {confirming && (
        <TopModal
          title={`Remove ${admin.full_name}?`}
          message="Their admin access ends at once, even if they are signed in now. The changes they made stay in the audit log."
          actionLabel={removing ? "Removing…" : "Remove admin"}
          actionVariant="danger"
          onAction={remove}
          onClose={() => setConfirming(false)}
          loading={removing}
        />
      )}
    </li>
  );
}
