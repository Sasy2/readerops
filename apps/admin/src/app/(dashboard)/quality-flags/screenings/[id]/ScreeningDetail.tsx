"use client";

import Link from "next/link";
import type { ReactNode } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Badge } from "@readerops/ui/Badge";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { ApiError } from "@readerops/core/api";
import { formatDateTime } from "@readerops/core/formatDate";
import { PageHeader, Panel } from "@/components/admin/Page";
import {
  ageOn,
  describeFlag,
  flagLabel,
  formatDuration,
  formatPower,
  humanize,
  outcomeLabel,
  stepTimeline,
  type AdminScreening,
  type ScreeningSymbol,
} from "@/lib/qualityFlags";

/**
 * GET /api/admin/screenings/{id} (A-36): the screening in full, most useful first. The summary
 * and flags show what to look at; the step timeline shows how long each part took; the folded
 * sections hold everything the phone recorded, down to every symbol, for a closer look.
 */
export function ScreeningDetail({ id }: { id: string }) {
  const screening = useApiData<{ data: AdminScreening }>(
    `/api/admin/screenings/${id}`,
  );

  if (screening.error) {
    if (
      screening.error instanceof ApiError &&
      screening.error.code === "not_found"
    ) {
      return (
        <EmptyState
          title="Screening not found"
          message="This link does not match any screening."
          action={
            <ButtonLink href="/quality-flags" variant="tinted">
              All flags
            </ButtonLink>
          }
        />
      );
    }
    return (
      <ApiDataError
        title="Could not load this screening"
        error={screening.error}
        onRetry={screening.reload}
      />
    );
  }
  if (!screening.data) return <LoadingState title="Loading screening…" />;

  const s = screening.data.data;

  return (
    <>
      <PageHeader
        title="Near vision screening"
        description={`Started ${formatDateTime(s.started_at)} by ${s.distributor.full_name}`}
      />
      <Summary screening={s} />
      <div className="grid gap-section lg:grid-cols-2">
        <FlagsPanel screening={s} />
        <StepsPanel screening={s} />
      </div>
      <Panel
        id="recorded-heading"
        title="What the phone recorded"
        description="Open a section for the details."
      >
        <div className="flex flex-col gap-2">
          <Fold title="Conditions and calibration">
            <Conditions screening={s} />
          </Fold>
          <Fold title={`Health questions (${s.red_flag_answers?.length ?? 0})`}>
            <HealthAnswers screening={s} />
          </Fold>
          <Fold title={`Trial powers (${s.fit_attempts?.length ?? 0})`}>
            <FitAttempts screening={s} />
          </Fold>
          <Fold title={`Symbols shown (${s.symbols.length})`}>
            <SymbolTable symbols={s.symbols} />
          </Fold>
        </div>
      </Panel>
    </>
  );
}

/** The result next to what the phone showed, and who, when and how long. */
function Summary({ screening: s }: { screening: AdminScreening }) {
  // S-73: the phone's result is provisional; a difference is worth a look, not an error.
  const differs = s.outcome !== null && s.outcome !== s.provisional_outcome;
  const durationMs = s.ended_at
    ? Date.parse(s.ended_at) - Date.parse(s.started_at)
    : null;

  return (
    <Panel id="summary-heading" title="Summary">
      <dl className="grid gap-x-8 sm:grid-cols-2">
        <Row label="Result">
          {outcomeLabel(s.outcome)}
          {s.outcome_reason && <Note>{humanize(s.outcome_reason)}</Note>}
        </Row>
        <Row label="The phone showed">
          <span className="flex flex-wrap items-center gap-2">
            {outcomeLabel(s.provisional_outcome)}
            {differs && <Badge tone="warning">Differs from the result</Badge>}
          </span>
          {s.provisional_reason && (
            <Note>{humanize(s.provisional_reason)}</Note>
          )}
        </Row>
        <Row label="Distributor">
          <Link
            href={`/distributors/${s.distributor.id}`}
            className="font-semibold text-accent underline-offset-4 hover:underline"
          >
            {s.distributor.full_name}
          </Link>
        </Row>
        <Row label="Customer">
          {s.customer.name ?? "Name deleted on request"}
          <Note>
            {ageOn(s.customer.date_of_birth, s.started_at)} years ·{" "}
            {humanize(s.customer.sex)}
          </Note>
        </Row>
        <Row label="Time taken">
          {durationMs === null ? "Did not end" : formatDuration(durationMs)}
          <Note>
            {formatDateTime(s.started_at)}
            {s.ended_at && ` to ${formatTime(s.ended_at)}`}
          </Note>
        </Row>
        <Row label="Powers">
          {[
            ["Started at", s.recommended_power],
            ["Chosen", s.chosen_power],
            ["Fit confirmed", s.fit_power],
          ]
            .filter(([, power]) => power !== null)
            .map(([label, power]) => `${label} ${formatPower(power as number)}`)
            .join(" · ") || "None"}
          {s.protocol_version !== null && (
            <Note>Protocol version {s.protocol_version}</Note>
          )}
        </Row>
      </dl>
    </Panel>
  );
}

function FlagsPanel({ screening: s }: { screening: AdminScreening }) {
  return (
    <Panel
      id="screening-flags-heading"
      title="Flags"
      count={s.quality_flags.length}
    >
      {s.quality_flags.length === 0 ? (
        <p className="text-ink-muted">The checks raised nothing here.</p>
      ) : (
        <ul className="flex flex-col gap-3">
          {s.quality_flags.map((flag) => (
            <li
              key={flag.id}
              className="flex flex-col gap-1 rounded-card bg-surface/70 p-4"
            >
              <span className="font-semibold">{flagLabel(flag.type)}</span>
              {describeFlag(flag).map((line) => (
                <span key={line} className="text-ink-muted">
                  {line}
                </span>
              ))}
            </li>
          ))}
        </ul>
      )}
    </Panel>
  );
}

/** A-36: when each step started, as the phone recorded it, and how long it lasted. */
function StepsPanel({ screening: s }: { screening: AdminScreening }) {
  const steps = stepTimeline(s.step_times, s.ended_at);

  return (
    <Panel
      id="steps-heading"
      title="Steps"
      description="When each step started on the phone, and how long it took."
    >
      {steps.length === 0 ? (
        <p className="text-ink-muted">The phone recorded no step times.</p>
      ) : (
        <ol className="flex flex-col">
          {steps.map((step) => (
            <li
              key={step.step}
              className="grid grid-cols-[1fr_auto] gap-x-4 border-t border-border py-2.5 first:border-t-0 first:pt-0"
            >
              <span className="font-semibold">{humanize(step.step)}</span>
              <span className="text-right tabular-nums">
                {step.durationMs === null
                  ? "–"
                  : formatDuration(step.durationMs)}
              </span>
              <time
                dateTime={step.startedAt}
                className="text-label text-ink-muted tabular-nums"
              >
                {formatTime(step.startedAt)}
              </time>
            </li>
          ))}
        </ol>
      )}
    </Panel>
  );
}

function Conditions({ screening: s }: { screening: AdminScreening }) {
  const yesNo = (value: boolean | null) =>
    value === null ? "Not recorded" : value ? "Yes" : "No";

  return (
    <dl className="grid gap-x-8 sm:grid-cols-2">
      <Row label="Brightness confirmed">{yesNo(s.brightness_confirmed)}</Row>
      <Row label="Light">
        {s.ambient_lux === null ? "No light sensor" : `${s.ambient_lux} lux`}
      </Row>
      <Row label="Distance string used">
        {yesNo(s.distance_string_confirmed)}
      </Row>
      <Row label="Near string used">{yesNo(s.near_string_confirmed)}</Row>
      {s.calibration ? (
        Object.entries(s.calibration).map(([key, value]) => (
          <Row key={key} label={humanize(key)}>
            <span className="break-all">{String(value)}</span>
          </Row>
        ))
      ) : (
        <Row label="Calibration">None saved</Row>
      )}
    </dl>
  );
}

function HealthAnswers({ screening: s }: { screening: AdminScreening }) {
  const answers = s.red_flag_answers ?? [];
  if (answers.length === 0) {
    return <p className="text-ink-muted">No health questions answered.</p>;
  }
  return (
    <dl className="flex flex-col">
      {answers.map((answer) => (
        <Row key={answer.question} label={answer.question}>
          {answer.answer ? "Yes" : "No"}
        </Row>
      ))}
    </dl>
  );
}

function FitAttempts({ screening: s }: { screening: AdminScreening }) {
  const attempts = s.fit_attempts ?? [];
  if (attempts.length === 0) {
    return <p className="text-ink-muted">No trial lenses tried.</p>;
  }
  return (
    <ol className="flex flex-col">
      {attempts.map((attempt, index) => (
        <li
          key={index}
          className="flex justify-between gap-4 border-t border-border py-2.5 tabular-nums first:border-t-0"
        >
          <span className="font-semibold">{formatPower(attempt.power)}</span>
          <span className="text-ink-muted">
            {attempt.clarity === null
              ? "No answer"
              : `Clear ${attempt.clarity === "at" ? "at" : attempt.clarity + " than"} the string`}
          </span>
        </li>
      ))}
    </ol>
  );
}

/** Every symbol in order, with what was answered: a repeated pattern shows up here. */
function SymbolTable({ symbols }: { symbols: ScreeningSymbol[] }) {
  if (symbols.length === 0) {
    return <p className="text-ink-muted">No symbols were shown.</p>;
  }
  return (
    <div className="max-h-[28rem] overflow-auto">
      <table className="w-full min-w-xl text-left text-label tabular-nums">
        <thead className="sticky top-0 bg-surface text-ink-muted">
          <tr>
            {[
              "#",
              "Part",
              "Eye",
              "Size (logMAR)",
              "Lens",
              "Shown",
              "Answered",
              "Time",
            ].map((heading) => (
              <th key={heading} scope="col" className="px-2 py-2 font-semibold">
                {heading}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {symbols.map((symbol) => (
            <tr key={symbol.sequence} className="border-t border-border">
              <td className="px-2 py-2">{symbol.sequence}</td>
              <td className="px-2 py-2">{humanize(symbol.phase)}</td>
              <td className="px-2 py-2">
                {symbol.eye ? humanize(symbol.eye) : "Both"}
                {symbol.pinhole ? ", pinhole" : ""}
              </td>
              <td className="px-2 py-2">{symbol.logmar ?? "–"}</td>
              <td className="px-2 py-2">
                {symbol.lens_power === null
                  ? "–"
                  : formatPower(symbol.lens_power)}
              </td>
              <td className="px-2 py-2">{symbol.shown}</td>
              <td className="px-2 py-2">
                <Answer symbol={symbol} />
              </td>
              <td className="px-2 py-2">
                {symbol.response_ms === null
                  ? "–"
                  : `${(symbol.response_ms / 1000).toFixed(1)} s`}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

/** The answer with a word, not only a colour, saying whether it matched. */
function Answer({ symbol }: { symbol: ScreeningSymbol }) {
  if (symbol.answered === null) {
    return <span className="text-ink-muted">Not seen</span>;
  }
  const right = symbol.answered === symbol.shown;
  return (
    <span className={right ? "text-success" : "text-danger"}>
      {symbol.answered} ({right ? "correct" : "wrong"})
    </span>
  );
}

/** A folded section: closed by default, so the page opens on what matters most. */
function Fold({ title, children }: { title: string; children: ReactNode }) {
  return (
    <details className="group rounded-card bg-surface/70">
      <summary className="flex min-h-touch cursor-pointer items-center px-4 font-semibold text-accent">
        {title}
      </summary>
      <div className="px-4 pb-4">{children}</div>
    </details>
  );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div className="flex flex-col gap-0.5 border-t border-border py-3">
      <dt className="text-label text-ink-muted">{label}</dt>
      <dd className="flex flex-col gap-0.5">{children}</dd>
    </div>
  );
}

function Note({ children }: { children: ReactNode }) {
  return <span className="text-label text-ink-muted">{children}</span>;
}

/** "10:01:05": the time of day a step started (Ghana is UTC all year). */
function formatTime(iso: string): string {
  return new Date(iso).toLocaleTimeString("en-GH", {
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
    hour12: false,
  });
}
