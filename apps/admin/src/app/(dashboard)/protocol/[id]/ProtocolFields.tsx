"use client";

import { ArrowUp, Plus, Trash2 } from "lucide-react";
import type { ReactNode } from "react";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import {
  SCALAR_FIELDS,
  type FieldGroup,
  type ProtocolErrors,
  type ProtocolForm,
  type ScalarField,
} from "@/lib/protocol";

type Props = {
  form: ProtocolForm;
  errors: ProtocolErrors;
  /** Absent for a published version: every value is shown as text, since it can never change. */
  onChange?: (form: ProtocolForm) => void;
};

/**
 * Every value of a protocol version, in the order an admin thinks about a screening: who is
 * screened, which power to start with, the reading levels, the trial fit, the device, and
 * what gets flagged. Each field's error is looked up by its API path.
 */
export function ProtocolFields({ form, errors, onChange }: Props) {
  const levels = form.ladder.map((level, index) => ({
    value: String(index),
    label: `${level.n || `Level ${index + 1}`} (logMAR ${level.logmar || "?"})`,
  }));

  function setScalar(key: ScalarField, value: string) {
    onChange?.({ ...form, scalars: { ...form.scalars, [key]: value } });
  }

  function scalars(group: FieldGroup) {
    return (
      <div className="grid gap-5 sm:grid-cols-2">
        {SCALAR_FIELDS.filter((field) => field.group === group).map((field) => {
          const label =
            "unit" in field ? `${field.label} (${field.unit})` : field.label;
          const hint = "hint" in field ? field.hint : undefined;
          const value = form.scalars[field.key];
          if (!onChange) {
            return (
              <ReadOnly
                key={field.key}
                label={field.label}
                value={
                  field.kind === "level"
                    ? (levels[Number(value)]?.label ?? value)
                    : `${value}${"unit" in field ? ` ${field.unit}` : ""}`
                }
              />
            );
          }
          return field.kind === "level" ? (
            <Select
              key={field.key}
              label={label}
              hint={hint}
              value={value}
              onChange={(event) => setScalar(field.key, event.target.value)}
              error={errors[field.key]}
            >
              <option value="">Choose a level</option>
              {levels.map((level) => (
                <option key={level.value} value={level.value}>
                  {level.label}
                </option>
              ))}
            </Select>
          ) : (
            <Input
              key={field.key}
              label={label}
              hint={hint}
              inputMode={field.kind === "integer" ? "numeric" : "decimal"}
              autoComplete="off"
              value={value}
              onChange={(event) => setScalar(field.key, event.target.value)}
              error={errors[field.key]}
            />
          );
        })}
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-section">
      <Section
        id="version"
        title="Version number"
        note="Each version has its own number, like 1.1.0."
      >
        {onChange ? (
          <div className="sm:w-48">
            <Input
              label="Version"
              autoComplete="off"
              value={form.version}
              onChange={(event) =>
                onChange({ ...form, version: event.target.value })
              }
              error={errors.version}
            />
          </div>
        ) : (
          <ReadOnly label="Version" value={form.version} />
        )}
      </Section>

      <Section
        id="customers"
        title="Who is screened"
        note="Customers who answer yes to any question are referred to eye care (A-10)."
      >
        {scalars("customers")}
        <RedFlags form={form} errors={errors} onChange={onChange} />
      </Section>

      <Section
        id="ages"
        title="Starting lens power by age"
        note="Rows in age order, with no ages in two rows (A-09)."
      >
        <AgeRows form={form} errors={errors} onChange={onChange} />
      </Section>

      <Section
        id="ladder"
        title="Reading levels"
        note="From the largest symbol to the smallest. Each level must have a lower logMAR than the one before (A-69)."
      >
        <LadderRows form={form} errors={errors} onChange={onChange} />
        {scalars("ladder")}
      </Section>

      <Section
        id="fit"
        title="Trial fit"
        note="The lens powers a fit may use (A-78, A-79)."
      >
        {scalars("fit")}
      </Section>

      <Section
        id="device"
        title="Distances and screen"
        note="How far away the customer reads, and what the phone screen must be able to show."
      >
        {scalars("device")}
      </Section>

      <Section
        id="timing"
        title="Quality flags"
        note="Screenings and answers faster than these are flagged for review (A-11, A-80)."
      >
        {scalars("timing")}
      </Section>
    </div>
  );
}

function Section({
  id,
  title,
  note,
  children,
}: {
  id: string;
  title: string;
  note: string;
  children: ReactNode;
}) {
  return (
    <section aria-labelledby={`${id}-heading`} className="flex flex-col gap-3">
      <div className="flex flex-col gap-1">
        <h2 id={`${id}-heading`} className="text-heading font-semibold">
          {title}
        </h2>
        <p className="text-ink-muted">{note}</p>
      </div>
      <Card className="flex flex-col gap-5">{children}</Card>
    </section>
  );
}

function ReadOnly({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex flex-col gap-0.5">
      <p className="text-label text-ink-muted">{label}</p>
      <p className="font-semibold tabular-nums">{value}</p>
    </div>
  );
}

/** A whole-list error from the server or the checks, e.g. "Add at least one question". */
function ListError({ message }: { message?: string }) {
  return message ? (
    <p role="alert" className="text-label font-semibold text-danger">
      {message}
    </p>
  ) : null;
}

/** Small icon button for a row: Remove or Move up. Always has a spoken label. */
function RowButton({
  label,
  onClick,
  children,
}: {
  label: string;
  onClick: () => void;
  children: ReactNode;
}) {
  return (
    <button
      type="button"
      onClick={onClick}
      className="mt-7 flex size-12 shrink-0 items-center justify-center rounded-pill text-ink-muted hover:bg-surface-hover"
    >
      {children}
      <span className="sr-only">{label}</span>
    </button>
  );
}

/** A-10: the red-flag questions, in the order they are asked. "Move up" changes that order. */
function RedFlags({ form, errors, onChange }: Props) {
  const flags = form.redFlags;
  const set = (redFlags: string[]) => onChange?.({ ...form, redFlags });

  if (!onChange) {
    return (
      <div className="flex flex-col gap-1">
        <p className="text-label text-ink-muted">Red-flag questions</p>
        <ol className="list-decimal pl-5 font-semibold">
          {flags.map((question) => (
            <li key={question}>{question}</li>
          ))}
        </ol>
      </div>
    );
  }

  return (
    <fieldset className="flex flex-col gap-4">
      <legend className="mb-1 text-label font-semibold">
        Red-flag questions, in the order they are asked
      </legend>
      <ListError message={errors.red_flags} />
      <ol className="flex flex-col gap-4">
        {flags.map((question, index) => (
          <li
            // Rows have no id; index keys are safe because every field is controlled by `form`.
            key={index}
            className="flex items-start gap-2"
          >
            <div className="flex-1">
              <Input
                label={`Question ${index + 1}`}
                autoComplete="off"
                value={question}
                onChange={(event) =>
                  set(
                    flags.map((q, at) =>
                      at === index ? event.target.value : q,
                    ),
                  )
                }
                error={errors[`red_flags.${index}`]}
              />
            </div>
            {index > 0 && (
              <RowButton
                label={`Move question ${index + 1} up`}
                onClick={() => {
                  const next = [...flags];
                  [next[index - 1], next[index]] = [
                    next[index],
                    next[index - 1],
                  ];
                  set(next);
                }}
              >
                <ArrowUp aria-hidden="true" className="size-5" />
              </RowButton>
            )}
            {flags.length > 1 && (
              <RowButton
                label={`Remove question ${index + 1}`}
                onClick={() => set(flags.filter((_, at) => at !== index))}
              >
                <Trash2 aria-hidden="true" className="size-5" />
              </RowButton>
            )}
          </li>
        ))}
      </ol>
      <div className="sm:w-64">
        <Button
          variant="tinted"
          icon={<Plus className="size-5" />}
          onClick={() => set([...flags, ""])}
        >
          Add a question
        </Button>
      </div>
    </fieldset>
  );
}

/** A-09: from age, to age, starting power. */
function AgeRows({ form, errors, onChange }: Props) {
  const rows = form.ageToPower;
  const set = (ageToPower: ProtocolForm["ageToPower"]) =>
    onChange?.({ ...form, ageToPower });
  const change = (
    index: number,
    part: "from" | "to" | "power",
    value: string,
  ) =>
    set(
      rows.map((row, at) => (at === index ? { ...row, [part]: value } : row)),
    );

  if (!onChange) {
    return (
      <table className="w-full text-left tabular-nums">
        <thead className="text-label text-ink-muted">
          <tr>
            <th scope="col" className="py-1 font-semibold">
              Ages
            </th>
            <th scope="col" className="py-1 font-semibold">
              Starting power
            </th>
          </tr>
        </thead>
        <tbody className="divide-y divide-border">
          {rows.map((row) => (
            <tr key={row.from}>
              <td className="py-2">
                {row.from} to {row.to}
              </td>
              <td className="py-2 font-semibold">+{row.power}</td>
            </tr>
          ))}
        </tbody>
      </table>
    );
  }

  return (
    <div className="flex flex-col gap-4">
      <ListError message={errors.age_to_power} />
      <ul className="flex flex-col gap-4">
        {rows.map((row, index) => (
          <li
            // Rows have no id; index keys are safe because every field is controlled by `form`.
            key={index}
            className="flex items-start gap-2"
          >
            <div className="grid flex-1 grid-cols-3 gap-3">
              <Input
                label={`From age, row ${index + 1}`}
                inputMode="numeric"
                value={row.from}
                onChange={(event) => change(index, "from", event.target.value)}
                error={errors[`age_to_power.${index}.from`]}
              />
              <Input
                label={`To age, row ${index + 1}`}
                inputMode="numeric"
                value={row.to}
                onChange={(event) => change(index, "to", event.target.value)}
                error={errors[`age_to_power.${index}.to`]}
              />
              <Input
                label={`Power, row ${index + 1}`}
                inputMode="decimal"
                value={row.power}
                onChange={(event) => change(index, "power", event.target.value)}
                error={errors[`age_to_power.${index}.power`]}
              />
            </div>
            {rows.length > 1 && (
              <RowButton
                label={`Remove age row ${index + 1}`}
                onClick={() => set(rows.filter((_, at) => at !== index))}
              >
                <Trash2 aria-hidden="true" className="size-5" />
              </RowButton>
            )}
          </li>
        ))}
      </ul>
      <div className="sm:w-64">
        <Button
          variant="tinted"
          icon={<Plus className="size-5" />}
          onClick={() => set([...rows, { from: "", to: "", power: "" }])}
        >
          Add an age row
        </Button>
      </div>
    </div>
  );
}

/** A-69: the reading levels, largest symbol first. Removing one can leave a level choice empty. */
function LadderRows({ form, errors, onChange }: Props) {
  const ladder = form.ladder;
  const set = (next: ProtocolForm["ladder"]) =>
    onChange?.({ ...form, ladder: next });
  const change = (index: number, part: "n" | "logmar", value: string) =>
    set(
      ladder.map((level, at) =>
        at === index ? { ...level, [part]: value } : level,
      ),
    );

  if (!onChange) {
    return (
      <ol className="grid grid-cols-2 gap-2 sm:grid-cols-4">
        {ladder.map((level) => (
          <li
            key={level.n}
            className="flex flex-col rounded-control bg-surface-subtle px-3 py-2 tabular-nums"
          >
            <span className="font-semibold">{level.n}</span>
            <span className="text-label text-ink-muted">
              logMAR {level.logmar}
            </span>
          </li>
        ))}
      </ol>
    );
  }

  return (
    <div className="flex flex-col gap-4">
      <ListError message={errors.ladder} />
      <ol className="flex flex-col gap-4">
        {ladder.map((level, index) => (
          <li
            // Rows have no id; index keys are safe because every field is controlled by `form`.
            key={index}
            className="flex items-start gap-2"
          >
            <div className="grid flex-1 grid-cols-2 gap-3">
              <Input
                label={`Name, level ${index + 1}`}
                autoComplete="off"
                value={level.n}
                onChange={(event) => change(index, "n", event.target.value)}
                error={errors[`ladder.${index}.n`]}
              />
              <Input
                label={`logMAR, level ${index + 1}`}
                inputMode="decimal"
                value={level.logmar}
                onChange={(event) =>
                  change(index, "logmar", event.target.value)
                }
                error={errors[`ladder.${index}.logmar`]}
              />
            </div>
            {ladder.length > 2 && (
              <RowButton
                label={`Remove level ${index + 1}`}
                onClick={() => set(ladder.filter((_, at) => at !== index))}
              >
                <Trash2 aria-hidden="true" className="size-5" />
              </RowButton>
            )}
          </li>
        ))}
      </ol>
      <div className="sm:w-64">
        <Button
          variant="tinted"
          icon={<Plus className="size-5" />}
          onClick={() => set([...ladder, { n: "", logmar: "" }])}
        >
          Add a level
        </Button>
      </div>
    </div>
  );
}
