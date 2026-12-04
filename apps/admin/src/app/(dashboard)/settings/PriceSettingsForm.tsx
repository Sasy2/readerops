"use client";

import { useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { LoadingState } from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import { formatDateTime } from "@readerops/core/formatDate";
import {
  PRICE_FIELDS,
  readPriceForm,
  serverPriceErrors,
  toPriceForm,
  type PriceErrors,
  type PriceForm,
  type PriceSettings,
} from "@/lib/priceSettings";

/**
 * GET and PUT /api/admin/price-settings (#100). Loads the current values, then the form.
 * There are no default amounts: the price and commission are open questions (Q-05, Q-06), so
 * empty fields stay empty until an admin sets them.
 */
export function PriceSettingsForm() {
  const settings = useApiData<{ data: PriceSettings }>(
    "/api/admin/price-settings",
  );

  if (settings.error) {
    return (
      <ApiDataError
        title="Could not load prices"
        error={settings.error}
        onRetry={settings.reload}
      />
    );
  }
  if (!settings.data) return <LoadingState />;
  return (
    <PriceFields
      // A fresh form after each save, starting from what the server stored.
      key={settings.data.data.updated_at ?? "unset"}
      settings={settings.data.data}
      onSaved={settings.reload}
    />
  );
}

function PriceFields({
  settings,
  onSaved,
}: {
  settings: PriceSettings;
  onSaved: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [form, setForm] = useState<PriceForm>(() => toPriceForm(settings));
  const [errors, setErrors] = useState<PriceErrors>({});
  const [saving, setSaving] = useState(false);

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const { errors: found, body } = readPriceForm(form);
    setErrors(found);
    if (!body) return;

    setSaving(true);
    try {
      await apiRequest("/api/admin/price-settings", { method: "PUT", body });
      showToast("Prices saved. New sales and deliveries use them.");
      onSaved();
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        setErrors(serverPriceErrors(error.details));
      } else {
        showApiError(error);
      }
      setSaving(false);
    }
  }

  return (
    <form noValidate onSubmit={save} className="flex flex-col gap-5">
      <p className="text-label text-ink-muted">
        {settings.updated_at
          ? `Last changed ${formatDateTime(settings.updated_at)}. Old sales and debts keep the amounts they were made with.`
          : "Not set yet. Sales, commission and stock credit need these amounts."}
      </p>
      <div className="grid gap-5 md:grid-cols-2">
        {PRICE_FIELDS.map((field) => (
          <Input
            key={field.key}
            label={`${field.label} (GH₵)`}
            hint={field.hint}
            inputMode="decimal"
            autoComplete="off"
            value={form[field.key]}
            onChange={(event) =>
              setForm((current) => ({
                ...current,
                [field.key]: event.target.value,
              }))
            }
            error={errors[field.key]}
          />
        ))}
      </div>
      <div className="md:w-64">
        <Button type="submit" variant="tinted" loading={saving}>
          {saving ? "Saving…" : "Save prices"}
        </Button>
      </div>
    </form>
  );
}
