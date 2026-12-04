"use client";

import { useId, useRef, useState, type FormEvent, type Ref } from "react";
import { Button } from "@readerops/ui/Button";
import { Field, controlClassName, describedBy } from "@readerops/ui/Field";
import { Input } from "@readerops/ui/Input";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import {
  regionBody,
  serverRegionErrors,
  validateRegion,
  type Region,
  type RegionErrors,
} from "@/lib/regions";

/**
 * Create a region (POST /api/admin/regions), or edit one when `region` is given
 * (PATCH /api/admin/regions/{id}). A name already in use comes back from the server as a field
 * error and shows on the name.
 */
export function RegionForm({
  region,
  onSaved,
  onCancel,
}: {
  region?: Region;
  onSaved: () => void;
  onCancel?: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [name, setName] = useState(region?.name ?? "");
  const [description, setDescription] = useState(region?.description ?? "");
  const [errors, setErrors] = useState<RegionErrors>({});
  const [saving, setSaving] = useState(false);
  const nameField = useRef<HTMLInputElement>(null);
  const descriptionField = useRef<HTMLTextAreaElement>(null);

  function focusFirstError(found: RegionErrors) {
    if (found.name) nameField.current?.focus();
    else if (found.description) descriptionField.current?.focus();
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const found = validateRegion(name, description);
    setErrors(found);
    if (found.name || found.description) return focusFirstError(found);

    setSaving(true);
    try {
      await apiRequest(
        region ? `/api/admin/regions/${region.id}` : "/api/admin/regions",
        {
          method: region ? "PATCH" : "POST",
          body: regionBody(name, description),
        },
      );
      showToast(region ? `${name.trim()} saved` : `${name.trim()} added`);
      if (!region) {
        setName("");
        setDescription("");
      }
      onSaved();
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        const fromServer = serverRegionErrors(error.details);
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
    <form noValidate onSubmit={submit} className="flex flex-col gap-5">
      <Input
        ref={nameField}
        autoFocus={Boolean(region)}
        label="Region name"
        autoComplete="off"
        value={name}
        onChange={(event) => setName(event.target.value)}
        error={errors.name}
      />
      <Description
        ref={descriptionField}
        value={description}
        onChange={setDescription}
        error={errors.description}
      />
      <div className={region ? "flex gap-3 md:w-96" : ""}>
        <Button
          type="submit"
          variant={region ? "tinted" : "primary"}
          loading={saving}
        >
          {saving ? "Saving…" : region ? "Save changes" : "Add region"}
        </Button>
        {onCancel && (
          <Button variant="tinted" onClick={onCancel}>
            Cancel
          </Button>
        )}
      </div>
    </form>
  );
}

/** A labelled multi-line field: descriptions can list several districts. */
function Description({
  ref,
  value,
  onChange,
  error,
}: {
  ref: Ref<HTMLTextAreaElement>;
  value: string;
  onChange: (value: string) => void;
  error?: string;
}) {
  const id = useId();
  const ids = { control: id, hint: `${id}-hint`, error: `${id}-error` };
  const hint = "Optional, e.g. the districts it covers";

  return (
    <Field ids={ids} label="Description" hint={hint} error={error}>
      <textarea
        ref={ref}
        id={id}
        rows={3}
        value={value}
        onChange={(event) => onChange(event.target.value)}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(ids, hint, error)}
        className={`${controlClassName(Boolean(error))} py-2`}
      />
    </Field>
  );
}
