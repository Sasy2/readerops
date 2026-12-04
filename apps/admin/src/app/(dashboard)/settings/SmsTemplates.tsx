"use client";

import { useId, useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Field, controlClassName, describedBy } from "@readerops/ui/Field";
import { LoadingState } from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest, type ApiList } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import {
  SMS_MAX_LENGTH,
  smsBodyError,
  templateName,
  type SmsTemplate,
} from "@/lib/smsTemplates";

/**
 * A-57: every SMS the system sends, each editable (GET and PUT /api/admin/sms-templates). A
 * saved text is used for every SMS sent from then on.
 */
export function SmsTemplates() {
  const templates = useApiData<ApiList<SmsTemplate>>(
    "/api/admin/sms-templates",
  );

  if (templates.data) {
    return (
      <ul className="grid gap-4 xl:grid-cols-2">
        {templates.data.data.map((template) => (
          <li key={template.key}>
            <TemplateEditor template={template} onSaved={templates.reload} />
          </li>
        ))}
      </ul>
    );
  }
  if (templates.error) {
    return (
      <ApiDataError
        title="Could not load SMS templates"
        error={templates.error}
        onRetry={templates.reload}
      />
    );
  }
  return <LoadingState />;
}

function TemplateEditor({
  template,
  onSaved,
}: {
  template: SmsTemplate;
  onSaved: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [body, setBody] = useState(template.body);
  const [error, setError] = useState<string>();
  const [saving, setSaving] = useState(false);
  const id = useId();
  const name = templateName(template.key);
  const changed = body !== template.body;

  const ids = { control: id, hint: `${id}-hint`, error: `${id}-error` };
  const hint =
    template.placeholders.length === 0
      ? "No placeholders: the same text goes to everyone."
      : `You can use ${template.placeholders.map((p) => `{${p}}`).join(", ")}.`;

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const found = smsBodyError(body, template.placeholders);
    setError(found);
    if (found) return;

    setSaving(true);
    try {
      await apiRequest(`/api/admin/sms-templates/${template.key}`, {
        method: "PUT",
        body: { body },
      });
      showToast(`${name} saved`);
      onSaved();
    } catch (failure) {
      if (failure instanceof ApiError && failure.code === "validation_failed") {
        setError(failure.details?.body?.[0] ?? failure.message);
      } else {
        showApiError(failure);
      }
    } finally {
      setSaving(false);
    }
  }

  return (
    <Card className="flex h-full flex-col gap-4">
      <div className="flex flex-col gap-0.5">
        <h3 className="font-semibold">{name}</h3>
        <p className="text-label text-ink-muted">
          Sent to{" "}
          {template.recipient === "distributor"
            ? "the distributor"
            : "the customer"}
        </p>
        <p className="text-label text-ink-muted">
          {template.edited && template.updated_at
            ? `Edited ${formatDate(template.updated_at)}`
            : "Default text"}
        </p>
      </div>
      <form noValidate onSubmit={save} className="flex flex-1 flex-col gap-3">
        <Field ids={ids} label="Message" hint={hint} error={error}>
          <textarea
            id={id}
            rows={4}
            value={body}
            onChange={(event) => setBody(event.target.value)}
            aria-invalid={error ? true : undefined}
            aria-describedby={describedBy(ids, hint, error)}
            className={`${controlClassName(Boolean(error))} py-2`}
          />
        </Field>
        <p
          className={`text-caption ${body.length > SMS_MAX_LENGTH ? "font-semibold text-danger" : "text-ink-subtle"}`}
        >
          {body.length} of {SMS_MAX_LENGTH} characters
        </p>
        <div className="mt-auto flex gap-3 md:w-96">
          <Button type="submit" variant="tinted" loading={saving}>
            {saving ? "Saving…" : "Save message"}
          </Button>
          {changed && (
            <Button
              variant="tinted"
              onClick={() => {
                setBody(template.body);
                setError(undefined);
              }}
            >
              Undo changes
            </Button>
          )}
        </div>
      </form>
    </Card>
  );
}
