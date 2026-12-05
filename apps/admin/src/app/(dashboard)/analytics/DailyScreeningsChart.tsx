"use client";

import { useState } from "react";
import { chartTop, formatDay, plural, type UsageDay } from "@/lib/usageMetrics";

/**
 * Screenings per day as bars (A-30), drawn with plain elements: one series, so no chart
 * library is needed. Hovering or tapping a day shows its screenings and how many distributors
 * screened. Screen readers get the same numbers from the table under it.
 */
export function DailyScreeningsChart({ days }: { days: UsageDay[] }) {
  const [active, setActive] = useState<number | null>(null);
  const top = chartTop(days);
  const busiest = days.reduce((best, day) =>
    day.screenings > best.screenings ? day : best,
  );
  // Keep a 2px gap between bars while there is room; 90 bars on a phone need 1px.
  const gap = days.length > 45 ? "gap-px" : "gap-0.5";

  return (
    <figure className="flex flex-col gap-3">
      <div className="grid grid-cols-[auto_1fr] gap-x-2">
        <YAxis top={top} />
        <div
          role="img"
          aria-label={`Screenings per day. The busiest day was ${formatDay(busiest.date)} with ${plural(busiest.screenings, "screening")}.`}
          className="relative h-52 border-b border-border-strong"
          // A finger "leaves" as it lifts, so on touch the tapped day stays until another tap.
          onPointerLeave={(event) => {
            if (event.pointerType === "mouse") setActive(null);
          }}
        >
          {[0.5, 1].map((share) => (
            <div
              key={share}
              aria-hidden="true"
              className="absolute inset-x-0 border-t border-border"
              style={{ bottom: `${share * 100}%` }}
            />
          ))}
          <div className={`absolute inset-0 flex items-end ${gap}`}>
            {days.map((day, index) => (
              <div
                key={day.date}
                className="flex h-full flex-1 items-end"
                onPointerEnter={() => setActive(index)}
                onPointerDown={() => setActive(index)}
              >
                {day.screenings > 0 && (
                  <div
                    className={`w-full rounded-t-[4px] ${active === index ? "bg-accent-deep" : "bg-accent"}`}
                    style={{
                      height: `max(2px, ${(day.screenings / top) * 100}%)`,
                    }}
                  />
                )}
              </div>
            ))}
          </div>
          {active !== null && (
            <Tooltip day={days[active]} index={active} count={days.length} />
          )}
        </div>
        <span />
        <XAxis days={days} />
      </div>
      <figcaption>
        <details className="text-label">
          <summary className="min-h-touch cursor-pointer content-center font-semibold text-accent">
            Show the numbers as a table
          </summary>
          <DaysTable days={days} />
        </details>
      </figcaption>
    </figure>
  );
}

/** Gridline values: 0, half and top, level with the lines. */
function YAxis({ top }: { top: number }) {
  return (
    <div
      aria-hidden="true"
      className="relative h-52 w-8 text-right text-caption text-ink-subtle tabular-nums"
    >
      {[0, top / 2, top].map((value) => (
        <span
          key={value}
          className="absolute right-0 translate-y-1/2"
          style={{ bottom: `${(value / top) * 100}%` }}
        >
          {value}
        </span>
      ))}
    </div>
  );
}

/** The first, middle and last day under the bars. */
function XAxis({ days }: { days: UsageDay[] }) {
  const middle = days[Math.floor((days.length - 1) / 2)];
  return (
    <div
      aria-hidden="true"
      className="flex justify-between pt-1.5 text-caption text-ink-subtle"
    >
      <span>{formatDay(days[0].date)}</span>
      {days.length > 2 && (
        <span className="hidden sm:inline">{formatDay(middle.date)}</span>
      )}
      <span>{formatDay(days[days.length - 1].date)}</span>
    </div>
  );
}

/** The hovered day, above its bar, kept inside the chart near the edges. */
function Tooltip({
  day,
  index,
  count,
}: {
  day: UsageDay;
  index: number;
  count: number;
}) {
  const centre = ((index + 0.5) / count) * 100;
  const shift = centre < 20 ? "0%" : centre > 80 ? "-100%" : "-50%";

  return (
    <div
      aria-hidden="true"
      className="pointer-events-none absolute top-0 z-10 flex flex-col rounded-control bg-surface px-3 py-2 text-label whitespace-nowrap shadow-elevated"
      style={{ left: `${centre}%`, transform: `translateX(${shift})` }}
    >
      <span className="font-semibold">{formatDay(day.date)}</span>
      <span className="tabular-nums">
        {plural(day.screenings, "screening")}
      </span>
      <span className="text-ink-muted tabular-nums">
        {plural(day.distributors, "distributor")} screened
      </span>
    </div>
  );
}

/** Every day's numbers, newest first, for screen readers and anyone who wants exact values. */
function DaysTable({ days }: { days: UsageDay[] }) {
  return (
    <div className="mt-2 max-h-80 overflow-y-auto">
      <table className="w-full text-left tabular-nums">
        <thead className="sticky top-0 bg-surface text-ink-muted">
          <tr>
            <th scope="col" className="py-2 font-semibold">
              Day
            </th>
            <th scope="col" className="py-2 text-right font-semibold">
              Screenings
            </th>
            <th scope="col" className="py-2 text-right font-semibold">
              Distributors
            </th>
          </tr>
        </thead>
        <tbody>
          {[...days].reverse().map((day) => (
            <tr key={day.date} className="border-t border-border">
              <th scope="row" className="py-2 font-normal">
                {formatDay(day.date)}
              </th>
              <td className="py-2 text-right">{day.screenings}</td>
              <td className="py-2 text-right">{day.distributors}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
