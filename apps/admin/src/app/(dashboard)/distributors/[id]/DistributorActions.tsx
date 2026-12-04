"use client";

import { useState, type FormEvent, type ReactNode } from "react";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { TopModal } from "@readerops/ui/TopModal";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { formatDate, todayIso } from "@readerops/core/formatDate";
import {
  pinError,
  trainingDateError,
  type Distributor,
} from "@/lib/distributors";

/**
 * A-03 to A-06: what controls a distributor's access. Each action says what it will do before
 * it happens and shows its result; every save reloads the distributor (`onChanged`).
 */
export function DistributorActions({
  distributor,
  onChanged,
}: {
  distributor: Distributor;
  onChanged: () => void;
}) {
  const active = distributor.status === "active";

  return (
    <section aria-labelledby="actions-heading" className="flex flex-col gap-3">
      <h2 id="actions-heading" className="text-heading font-semibold">
        Access
      </h2>
      <Card className="flex flex-col divide-y divide-border p-0">
        <TrainingAction distributor={distributor} onSaved={onChanged} />
        {active ? (
          <>
            <ResetPinAction distributor={distributor} />
            <DeactivateAction distributor={distributor} onDone={onChanged} />
          </>
        ) : (
          <p className="p-gutter text-ink-muted">
            Deactivated: they cannot sign in. Their records are kept.
          </p>
        )}
      </Card>
    </section>
  );
}

/** A-03, A-04: the training date. Until it is set they cannot screen; sending it again corrects it. */
function TrainingAction({
  distributor,
  onSaved,
}: {
  distributor: Distributor;
  onSaved: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [editing, setEditing] = useState(false);
  const [date, setDate] = useState(distributor.trained_on ?? "");
  const [error, setError] = useState<string>();
  const [saving, setSaving] = useState(false);

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const found = trainingDateError(date, todayIso());
    setError(found);
    if (found) return;

    setSaving(true);
    try {
      await apiRequest(`/api/admin/distributors/${distributor.id}/training`, {
        method: "PUT",
        body: { trained_on: date },
      });
      showToast(
        distributor.trained_on
          ? "Training date corrected"
          : `Training recorded. ${distributor.full_name} can now screen.`,
      );
      setEditing(false);
      onSaved();
    } catch (failure) {
      if (failure instanceof ApiError && failure.code === "validation_failed") {
        setError(failure.details?.trained_on?.[0] ?? failure.message);
      } else {
        showApiError(failure);
      }
    } finally {
      setSaving(false);
    }
  }

  if (editing) {
    return (
      <form noValidate onSubmit={save} className="flex flex-col gap-4 p-gutter">
        <Input
          autoFocus
          label="Training date"
          hint="The day they finished training. Not in the future."
          type="date"
          max={todayIso()}
          value={date}
          onChange={(event) => setDate(event.target.value)}
          error={error}
        />
        <div className="flex gap-3">
          <Button type="submit" variant="tinted" loading={saving}>
            {saving ? "Saving…" : "Save date"}
          </Button>
          <Button variant="tinted" onClick={() => setEditing(false)}>
            Cancel
          </Button>
        </div>
      </form>
    );
  }

  return (
    <ActionRow
      title="Training"
      detail={
        distributor.trained_on
          ? `Trained on ${formatDate(distributor.trained_on)}`
          : "Not trained yet, so they cannot screen."
      }
    >
      <Button variant="tinted" onClick={() => setEditing(true)}>
        {distributor.trained_on ? "Correct date" : "Record training"}
      </Button>
    </ActionRow>
  );
}

/** A-06: set a new 6-digit PIN. The admin hands it over in person; signed-in phones stay signed in. */
function ResetPinAction({ distributor }: { distributor: Distributor }) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [open, setOpen] = useState(false);
  const [pin, setPin] = useState("");
  const [error, setError] = useState<string>();
  const [saving, setSaving] = useState(false);

  function close() {
    setOpen(false);
    setPin("");
    setError(undefined);
  }

  async function reset() {
    if (saving) return;
    const found = pinError(pin);
    setError(found);
    if (found) return;

    setSaving(true);
    try {
      await apiRequest(`/api/admin/distributors/${distributor.id}/pin`, {
        method: "PUT",
        body: { pin: pin.trim() },
      });
      showToast(
        `PIN reset. Give ${distributor.full_name} the new PIN in person.`,
      );
      close();
    } catch (failure) {
      if (failure instanceof ApiError && failure.code === "validation_failed") {
        setError(failure.details?.pin?.[0] ?? failure.message);
      } else {
        showApiError(failure);
      }
    } finally {
      setSaving(false);
    }
  }

  return (
    <ActionRow title="PIN" detail="Set a new PIN if they forgot theirs.">
      <Button variant="tinted" onClick={() => setOpen(true)}>
        Reset PIN
      </Button>
      {open && (
        <TopModal
          title={`Reset ${distributor.full_name}'s PIN`}
          message="Their old PIN stops working. Give them the new one in person."
          actionLabel={saving ? "Resetting…" : "Reset PIN"}
          onAction={reset}
          onClose={close}
          loading={saving}
        >
          <Input
            label="New PIN"
            hint="6 digits"
            inputMode="numeric"
            autoComplete="off"
            maxLength={6}
            value={pin}
            onChange={(event) => setPin(event.target.value)}
            onKeyDown={(event) => event.key === "Enter" && void reset()}
            error={error}
          />
        </TopModal>
      )}
    </ActionRow>
  );
}

/** A-05: their access ends at once, even on a signed-in phone. Records are kept. */
function DeactivateAction({
  distributor,
  onDone,
}: {
  distributor: Distributor;
  onDone: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [open, setOpen] = useState(false);
  const [saving, setSaving] = useState(false);

  async function deactivate() {
    if (saving) return;
    setSaving(true);
    try {
      await apiRequest(`/api/admin/distributors/${distributor.id}/deactivate`, {
        method: "POST",
      });
      showToast(`${distributor.full_name} deactivated`);
      setOpen(false);
      onDone();
    } catch (failure) {
      showApiError(failure);
    } finally {
      setSaving(false);
    }
  }

  return (
    <ActionRow
      title="Deactivate"
      detail="Stop them using the app, for example when they leave."
    >
      <Button variant="danger" onClick={() => setOpen(true)}>
        Deactivate
      </Button>
      {open && (
        <TopModal
          title={`Deactivate ${distributor.full_name}?`}
          message="They are signed out at once and cannot sign in again. Their screenings, sales and stock records are kept. This cannot be turned back on here."
          actionLabel={saving ? "Deactivating…" : "Deactivate"}
          actionVariant="danger"
          onAction={deactivate}
          onClose={() => setOpen(false)}
          loading={saving}
        />
      )}
    </ActionRow>
  );
}

function ActionRow({
  title,
  detail,
  children,
}: {
  title: string;
  detail: string;
  children: ReactNode;
}) {
  return (
    <div className="flex flex-col gap-3 p-gutter">
      <div className="flex flex-col gap-0.5">
        <h3 className="font-semibold">{title}</h3>
        <p className="text-label text-ink-muted">{detail}</p>
      </div>
      {children}
    </div>
  );
}
