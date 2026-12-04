"use client";

import { Pencil } from "lucide-react";
import { useId, useState, type FormEvent } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { Button } from "@readerops/ui/Button";
import { Field, controlClassName, describedBy } from "@readerops/ui/Field";
import { LoadingState } from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest, type ApiList } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import {
  lengthNote,
  templateError,
  templateTitle,
  type SmsTemplate,
} from "@/lib/smsTemplates";

/** A-57: the six SMS texts (GET /api/admin/sms-templates), each edited in place. */
export function SmsTemplates() {
  const templates = useApiData<ApiList<SmsTemplate>>(
    "/api/admin/sms-templates",
  );

  return (
    <section aria-labelledby="sms-heading" className="flex flex-col gap-3">
      <div className="flex flex-col gap-1">
        <h2 id="sms-heading" className="text-heading font-semibold">
          SMS messages
        </h2>
        <p className="text-ink-muted">
          The texts customers and distributors receive. Words in {"{braces}"}{" "}
          are filled in for each message.
        </p>
      </div>
      {templates.error ? (
        <ApiDataError
          title="Could not load SMS messages"
          error={templates.error}
          onRetry={templates.reload}
        />
      ) : !templates.data ? (
        <LoadingState />
      ) : (
        <ul className="grid gap-3 lg:grid-cols-2">
          {templates.data.data.map((template) => (
            <TemplateCard
              key={`${template.key}-${template.updated_at}`}
              template={template}
              onSaved={templates.reload}
            />
          ))}
        </ul>
      )}
    </section>
  );
}

/** PUT /api/admin/sms-templates/{key}. The new text is used for every SMS from then on. */
function TemplateCard({
  template,
  onSaved,
}: {
  template: SmsTemplate;
  onSaved: () => void;
}) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const id = useId();
  const [editing, setEditing] = useState(false);
  const [body, setBody] = useState(template.body);
  const [error, setError] = useState<string>();
  const [saving, setSaving] = useState(false);
  const { title, when } = templateTitle(template.key);
  const ids = { control: id, hint: `${id}-hint`, error: `${id}-error` };
  const hint = `You can use ${template.placeholders.map((name) => `{${name}}`).join(", ")}. ${lengthNote(body)}.`;

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (saving) return;
    const found = templateError(body, template.placeholders);
    setError(found);
    if (found) return;

    setSaving(true);
    try {
      await apiRequest(`/api/admin/sms-templates/${template.key}`, {
        method: "PUT",
        body: { body },
      });
      showToast(`${title} message saved`);
      onSaved();
    } catch (failure) {
      if (failure instanceof ApiError && failure.code === "validation_failed") {
        setError(failure.details?.body?.[0] ?? failure.message);
      } else {
        showApiError(failure);
      }
      setSaving(false);
    }
  }

  return (
    <li className="flex flex-col gap-3 rounded-card border border-border bg-surface p-gutter">
      <div className="flex items-start justify-between gap-3">
        <div className="flex flex-col">
          <h3 className="font-semibold">{title}</h3>
          <p className="text-label text-ink-muted">{when}</p>
        </div>
        <Badge tone={template.edited ? "info" : "neutral"}>
          {template.edited
            ? `Edited ${formatDate(template.updated_at)}`
            : "Default"}
        </Badge>
      </div>
      {editing ? (
        <form noValidate onSubmit={save} className="flex flex-col gap-3">
          <Field ids={ids} label={`${title} text`} hint={hint} error={error}>
            <textarea
              id={id}
              autoFocus
              rows={4}
              value={body}
              onChange={(event) => setBody(event.target.value)}
              aria-invalid={error ? true : undefined}
              aria-describedby={describedBy(ids, hint, error)}
              className={`${controlClassName(Boolean(error))} py-2`}
            />
          </Field>
          <div className="flex gap-3">
            <Button type="submit" variant="tinted" loading={saving}>
              {saving ? "Saving…" : "Save message"}
            </Button>
            <Button
              variant="tinted"
              onClick={() => {
                setBody(template.body);
                setError(undefined);
                setEditing(false);
              }}
            >
              Cancel
            </Button>
          </div>
        </form>
      ) : (
        <>
          <p className="rounded-control bg-surface-subtle px-3 py-2 break-words">
            {template.body}
          </p>
          <button
            type="button"
            onClick={() => setEditing(true)}
            className="flex min-h-touch w-fit items-center gap-2 rounded-pill px-4 text-label font-semibold text-accent hover:bg-accent-tint"
          >
            <Pencil aria-hidden="true" className="size-4" />
            Edit<span className="sr-only"> the {title} message</span>
          </button>
        </>
      )}
    </li>
  );
}
