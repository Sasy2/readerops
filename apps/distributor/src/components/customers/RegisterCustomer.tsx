"use client";

import { useId, useRef, useState, type FormEvent } from "react";
import { ApiError, apiRequest } from "@readerops/core/api";
import { formatDate } from "@readerops/core/formatDate";
import { formatGhanaPhone, normalizeGhanaPhone } from "@readerops/core/phone";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Group, Row } from "@readerops/ui/Group";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import { StepIndicator } from "@readerops/ui/StepIndicator";
import { TopModal } from "@readerops/ui/TopModal";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import {
  LANGUAGES,
  emptyRegisterForm,
  languageLabel,
  lookupCustomer,
  registerBody,
  serverRegisterErrors,
  sexLabel,
  validateRegisterForm,
  type Customer,
  type RegisterErrors,
  type RegisterForm,
} from "@/lib/customer";
import type { Sex } from "@/screening/types";

const FIELD_ORDER = [
  "phone",
  "name",
  "dateOfBirth",
  "sex",
  "language",
] as const satisfies (keyof RegisterForm)[];

type Problem = "no_consent" | "offline" | "already_registered";

/**
 * D-08, D-09: register a new customer in two steps, their details and then their consent. Saving
 * only happens on the consent step, and only once the box is ticked: without consent nothing is
 * sent (X-15).
 */
export function RegisterCustomer({
  phone,
  today,
  onCancel,
  onSaved,
  onAlreadyRegistered,
}: {
  phone: string;
  /** YYYY-MM-DD, for the date of birth's limit. */
  today: string;
  onCancel: () => void;
  onSaved: (customer: Customer, phone: string) => void;
  onAlreadyRegistered: (customer: Customer, phone: string) => void;
}) {
  const showApiError = useApiErrorToast();
  const [step, setStep] = useState<"details" | "consent">("details");
  const [form, setForm] = useState<RegisterForm>(() =>
    emptyRegisterForm(phone),
  );
  const [errors, setErrors] = useState<RegisterErrors>({});
  const [consent, setConsent] = useState(false);
  const [saving, setSaving] = useState(false);
  const [opening, setOpening] = useState(false);
  const [problem, setProblem] = useState<Problem | null>(null);
  const fields = useRef<
    Partial<Record<keyof RegisterForm, HTMLElement | null>>
  >({});

  function change<Field extends keyof RegisterForm>(
    field: Field,
    value: RegisterForm[Field],
  ) {
    setForm((current) => ({ ...current, [field]: value }));
    setErrors((current) => ({ ...current, [field]: undefined }));
  }

  function showErrors(found: RegisterErrors) {
    setErrors(found);
    setStep("details");
    const first = FIELD_ORDER.find((field) => found[field]);
    // After the details step renders again.
    if (first) requestAnimationFrame(() => fields.current[first]?.focus());
  }

  function toConsent(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const found = validateRegisterForm(form, today);
    if (Object.values(found).some(Boolean)) return showErrors(found);
    setConsent(false);
    setStep("consent");
    window.scrollTo({ top: 0 });
  }

  async function save() {
    if (saving) return;
    if (!consent) return setProblem("no_consent");

    setSaving(true);
    try {
      const { data } = await apiRequest<{ data: Customer }>(
        "/api/distributor/customers",
        { method: "POST", body: registerBody(form, consent) },
      );
      onSaved(data, form.phone);
    } catch (error) {
      if (error instanceof ApiError && error.code === "conflict") {
        setProblem("already_registered");
      } else if (
        error instanceof ApiError &&
        error.code === "validation_failed"
      ) {
        if (error.details?.consent) setProblem("no_consent");
        else showErrors(serverRegisterErrors(error.details));
      } else if (error instanceof ApiError && error.code === "network_error") {
        setProblem("offline");
      } else {
        showApiError(error);
      }
    } finally {
      setSaving(false);
    }
  }

  /** 409: open the existing customer instead of registering them twice. */
  async function openExisting() {
    setOpening(true);
    try {
      onAlreadyRegistered(await lookupCustomer(form.phone), form.phone);
    } catch (error) {
      setProblem(null);
      showApiError(error);
    } finally {
      setOpening(false);
    }
  }

  return (
    <section aria-labelledby="register-heading" className="flex flex-col gap-4">
      <div className="flex flex-col gap-3">
        <h2 id="register-heading" className="text-heading font-semibold">
          Register new customer
        </h2>
        <StepIndicator
          current={step === "details" ? 1 : 2}
          total={2}
          label={step === "details" ? "Their details" : "Their consent"}
        />
      </div>

      {step === "details" ? (
        <Card>
          <form noValidate onSubmit={toConsent} className="flex flex-col gap-5">
            <Input
              ref={(element) => {
                fields.current.phone = element;
              }}
              label="Phone number"
              type="tel"
              inputMode="tel"
              autoComplete="off"
              value={form.phone}
              onChange={(event) => change("phone", event.target.value)}
              error={errors.phone}
            />
            <Input
              ref={(element) => {
                fields.current.name = element;
              }}
              label="Full name"
              autoComplete="off"
              autoCapitalize="words"
              maxLength={120}
              value={form.name}
              onChange={(event) => change("name", event.target.value)}
              error={errors.name}
            />
            <Input
              ref={(element) => {
                fields.current.dateOfBirth = element;
              }}
              label="Date of birth"
              type="date"
              min="1900-01-02"
              max={today}
              value={form.dateOfBirth}
              onChange={(event) => change("dateOfBirth", event.target.value)}
              error={errors.dateOfBirth}
            />
            <SexChoice
              value={form.sex}
              onChange={(sex) => change("sex", sex)}
              error={errors.sex}
              firstRef={(element) => {
                fields.current.sex = element;
              }}
            />
            <Select
              ref={(element) => {
                fields.current.language = element;
              }}
              label="Language"
              hint="The language they want to use"
              value={form.language}
              onChange={(event) => change("language", event.target.value)}
              error={errors.language}
            >
              <option value="">Choose</option>
              {LANGUAGES.map((language) => (
                <option key={language.code} value={language.code}>
                  {language.label}
                </option>
              ))}
            </Select>
            <div className="flex flex-col gap-3">
              <Button type="submit">Next: ask for consent</Button>
              <Button variant="tinted" onClick={onCancel}>
                Cancel
              </Button>
            </div>
          </form>
        </Card>
      ) : (
        <ConsentStep
          form={form}
          consent={consent}
          onConsent={setConsent}
          saving={saving}
          onSave={save}
          onBack={() => setStep("details")}
        />
      )}

      {problem === "no_consent" && (
        <TopModal
          title="Ask for consent first"
          message="Read the words to the customer. Tick the box only if they agree. If they say no, nothing is saved."
          onClose={() => setProblem(null)}
        />
      )}
      {problem === "offline" && (
        <TopModal
          title="Not saved: no connection"
          message="The details are still filled in. Save again when you have internet."
          onClose={() => setProblem(null)}
        />
      )}
      {problem === "already_registered" && (
        <TopModal
          title="Already registered"
          message="A customer with this phone number is already registered. Open their record instead."
          actionLabel="Open their record"
          cancelLabel="Stay here"
          loading={opening}
          onAction={openExisting}
          onClose={() => setProblem(null)}
        />
      )}
    </section>
  );
}

/** Two large choices instead of a small segmented control: 48px targets (AGENTS.md). */
function SexChoice({
  value,
  onChange,
  error,
  firstRef,
}: {
  value: Sex | "";
  onChange: (sex: Sex) => void;
  error?: string;
  firstRef: (element: HTMLInputElement | null) => void;
}) {
  const errorId = useId();
  return (
    <fieldset
      aria-describedby={error ? errorId : undefined}
      className="flex flex-col gap-1.5"
    >
      <legend className="mb-1.5 text-label font-semibold text-ink">Sex</legend>
      {error && (
        <p id={errorId} className="text-label font-semibold text-danger">
          {error}
        </p>
      )}
      <div className="grid grid-cols-2 gap-3">
        {(["female", "male"] as const).map((sex, index) => (
          <label
            key={sex}
            className={`flex min-h-touch cursor-pointer items-center justify-center rounded-control border-2 font-semibold transition-colors has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-focus ${
              value === sex
                ? "border-accent bg-accent-tint text-accent"
                : error
                  ? "border-danger bg-surface"
                  : "border-border-strong bg-surface"
            }`}
          >
            <input
              ref={index === 0 ? firstRef : undefined}
              type="radio"
              name="sex"
              value={sex}
              checked={value === sex}
              onChange={() => onChange(sex)}
              className="sr-only"
            />
            {sexLabel(sex)}
          </label>
        ))}
      </div>
    </fieldset>
  );
}

/**
 * D-09, X-15: the distributor reads the request aloud, shows what will be saved, and ticks the
 * box only when the customer agrees.
 */
function ConsentStep({
  form,
  consent,
  onConsent,
  saving,
  onSave,
  onBack,
}: {
  form: RegisterForm;
  consent: boolean;
  onConsent: (consent: boolean) => void;
  saving: boolean;
  onSave: () => void;
  onBack: () => void;
}) {
  const normalized = normalizeGhanaPhone(form.phone);
  return (
    <div className="flex flex-col gap-5">
      <figure className="flex flex-col gap-2 rounded-card bg-accent-tint px-gutter py-5">
        <figcaption className="text-label font-semibold text-accent">
          Read this to the customer
        </figcaption>
        <blockquote className="text-heading leading-snug text-ink">
          “We would like to save your name, phone number, date of birth, sex and
          language, to keep a record of your near vision screenings. You can ask
          us to delete them at any time. Do you agree?”
        </blockquote>
      </figure>

      <Group header="What will be saved">
        <SummaryRow label="Name" value={form.name.trim()} />
        <SummaryRow
          label="Phone"
          value={normalized ? formatGhanaPhone(normalized) : form.phone}
        />
        <SummaryRow
          label="Date of birth"
          value={formatDate(form.dateOfBirth)}
        />
        <SummaryRow label="Sex" value={form.sex ? sexLabel(form.sex) : ""} />
        <SummaryRow label="Language" value={languageLabel(form.language)} />
      </Group>

      <label
        className={`flex min-h-touch-lg cursor-pointer items-center gap-4 rounded-card border-2 px-gutter py-3 transition-colors has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-focus ${
          consent
            ? "border-accent bg-accent-tint"
            : "border-border-strong bg-surface"
        }`}
      >
        <input
          type="checkbox"
          checked={consent}
          onChange={(event) => onConsent(event.target.checked)}
          className="size-6 shrink-0 accent-accent"
        />
        <span className="font-semibold">The customer agrees</span>
      </label>

      <div className="flex flex-col gap-3">
        <Button loading={saving} onClick={onSave}>
          {saving ? "Saving…" : "Save customer"}
        </Button>
        <Button variant="tinted" onClick={onBack}>
          Back
        </Button>
      </div>
    </div>
  );
}

function SummaryRow({ label, value }: { label: string; value: string }) {
  return (
    <Row className="justify-between">
      <span className="text-ink-muted">{label}</span>
      <span className="text-right font-semibold">{value}</span>
    </Row>
  );
}
