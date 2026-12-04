"use client";

import { useRouter } from "next/navigation";
import { useRef, useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { TopModal } from "@readerops/ui/TopModal";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest, type ApiList } from "@readerops/core/api";
import {
  hasErrors,
  registrationBody,
  serverRegistrationErrors,
  validateRegistration,
  type Distributor,
  type RegistrationErrors,
  type RegistrationForm,
} from "@/lib/distributors";
import type { Region } from "@/lib/regions";
import { RegionSelect } from "../RegionSelect";

const EMPTY: RegistrationForm = {
  fullName: "",
  phone: "",
  regionId: "",
  community: "",
  pin: "",
};

/** Field order, so the first field with a mistake gets the focus. */
const ORDER: (keyof RegistrationForm)[] = [
  "fullName",
  "phone",
  "regionId",
  "community",
  "pin",
];

/**
 * Loads the regions, then shows the register form. A distributor needs a region (A-01), so
 * with no regions yet it sends the admin to add one first.
 */
export function RegisterDistributor() {
  const regions = useApiData<ApiList<Region>>("/api/admin/regions");

  if (regions.error) {
    return (
      <ApiDataError
        title="Could not load regions"
        error={regions.error}
        onRetry={regions.reload}
      />
    );
  }
  if (!regions.data) return <LoadingState />;
  if (regions.data.data.length === 0) {
    return (
      <EmptyState
        title="Add a region first"
        message="Every distributor works in a region. Add one, then come back."
        action={<ButtonLink href="/regions">Add a region</ButtonLink>}
      />
    );
  }
  return (
    <Card>
      <RegisterForm regions={regions.data.data} />
    </Card>
  );
}

/**
 * POST /api/admin/distributors with a phone + PIN login (A-02). On success a modal repeats the
 * PIN, because the admin must hand it over in person, then opens the new distributor's page.
 */
function RegisterForm({ regions }: { regions: Region[] }) {
  const router = useRouter();
  const showApiError = useApiErrorToast();
  const [form, setForm] = useState<RegistrationForm>(EMPTY);
  const [errors, setErrors] = useState<RegistrationErrors>({});
  const [saving, setSaving] = useState(false);
  const [registered, setRegistered] = useState<Distributor | null>(null);
  const fields = useRef<
    Partial<Record<keyof RegistrationForm, HTMLElement | null>>
  >({});

  function change(field: keyof RegistrationForm, value: string) {
    setForm((current) => ({ ...current, [field]: value }));
  }

  function focusFirstError(found: RegistrationErrors) {
    const first = ORDER.find((field) => found[field]);
    if (first) fields.current[first]?.focus();
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const found = validateRegistration(form);
    setErrors(found);
    if (hasErrors(found)) return focusFirstError(found);

    setSaving(true);
    try {
      const { data } = await apiRequest<{ data: Distributor }>(
        "/api/admin/distributors",
        { method: "POST", body: registrationBody(form) },
      );
      setRegistered(data);
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        const fromServer = serverRegistrationErrors(error.details);
        setErrors(fromServer);
        focusFirstError(fromServer);
      } else {
        showApiError(error);
      }
    } finally {
      setSaving(false);
    }
  }

  return (
    <>
      <form noValidate onSubmit={submit} className="flex flex-col gap-5">
        <Input
          ref={(element) => {
            fields.current.fullName = element;
          }}
          label="Full name"
          autoComplete="off"
          value={form.fullName}
          onChange={(event) => change("fullName", event.target.value)}
          error={errors.fullName}
        />
        <Input
          ref={(element) => {
            fields.current.phone = element;
          }}
          label="Phone number"
          hint="A Ghana number, like 024 123 4567"
          type="tel"
          inputMode="tel"
          autoComplete="off"
          value={form.phone}
          onChange={(event) => change("phone", event.target.value)}
          error={errors.phone}
        />
        <div className="grid gap-5 sm:grid-cols-2">
          <RegionSelect
            ref={(element) => {
              fields.current.regionId = element;
            }}
            regions={regions}
            value={form.regionId}
            onChange={(regionId) => change("regionId", regionId)}
            error={errors.regionId}
          />
          <Input
            ref={(element) => {
              fields.current.community = element;
            }}
            label="Community"
            hint="The town or village they serve"
            autoComplete="off"
            value={form.community}
            onChange={(event) => change("community", event.target.value)}
            error={errors.community}
          />
        </div>
        <Input
          ref={(element) => {
            fields.current.pin = element;
          }}
          label="PIN"
          hint="6 digits. Give it to them in person."
          inputMode="numeric"
          autoComplete="off"
          maxLength={6}
          value={form.pin}
          onChange={(event) => change("pin", event.target.value)}
          error={errors.pin}
        />
        <Button type="submit" loading={saving}>
          {saving ? "Registering…" : "Register distributor"}
        </Button>
      </form>

      {registered && (
        <TopModal
          title={`${registered.full_name} is registered`}
          message={`They sign in with ${registered.phone ?? form.phone.trim()} and PIN ${form.pin.trim()}. Give them the PIN in person.`}
          actionLabel="Open their page"
          onClose={() => router.push(`/distributors/${registered.id}`)}
        />
      )}
    </>
  );
}
