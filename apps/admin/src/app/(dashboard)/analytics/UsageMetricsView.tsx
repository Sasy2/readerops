"use client";

import { useState } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { SegmentedControl } from "@readerops/ui/SegmentedControl";
import { Select } from "@readerops/ui/Select";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import type { ApiList } from "@readerops/core/api";
import { formatDate, todayIso } from "@readerops/core/formatDate";
import { Figures, Panel } from "@/components/admin/Page";
import type { Region } from "@/lib/regions";
import {
  PERIOD_DAYS,
  formatPerDay,
  formatRate,
  plural,
  usageMetricsPath,
  type PeriodDays,
  type UsageMetrics,
} from "@/lib/usageMetrics";
import { DailyScreeningsChart } from "./DailyScreeningsChart";

const PERIOD_OPTIONS = PERIOD_DAYS.map((days) => ({
  value: String(days),
  label: `Last ${days} days`,
}));

/**
 * The analytics page's body (#113, A-29 to A-33): a period and region filter, the usage tiles,
 * then screenings per day. While a new period loads, the last numbers stay on screen, dimmed.
 */
export function UsageMetricsView() {
  const [today] = useState(() => todayIso());
  const [days, setDays] = useState<PeriodDays>(30);
  const [regionId, setRegionId] = useState("");
  const metrics = useApiData<{ data: UsageMetrics }>(
    usageMetricsPath(days, today, regionId),
  );
  const usage = metrics.data?.data;

  return (
    <>
      <Filters
        days={days}
        onDaysChange={setDays}
        regionId={regionId}
        onRegionChange={setRegionId}
      />

      {metrics.error ? (
        <div className="rounded-sheet glass py-6">
          <ApiDataError
            title="Could not load the numbers"
            error={metrics.error}
            onRetry={metrics.reload}
          />
        </div>
      ) : !usage ? (
        <div className="rounded-sheet glass py-6">
          <LoadingState title="Loading the numbers…" />
        </div>
      ) : (
        <div
          aria-busy={metrics.loading}
          className={`flex flex-col gap-section transition-opacity ${metrics.loading ? "opacity-60" : ""}`}
        >
          <UsageFigures usage={usage} />
          <Panel
            id="screenings-heading"
            title="Screenings per day"
            description={`${formatDate(usage.period.from)} to ${formatDate(usage.period.to)} · ${plural(usage.screenings.total, "screening")}`}
          >
            {usage.screenings.total === 0 ? (
              <EmptyState
                title="No screenings in these days"
                message="Try a longer period or another region."
              />
            ) : (
              // A new period or region starts a fresh chart, so no tooltip points at an old day.
              <DailyScreeningsChart
                key={`${usage.period.from}:${usage.period.region_id}`}
                days={usage.screenings.by_day}
              />
            )}
          </Panel>
        </div>
      )}
    </>
  );
}

/** The period buttons and the region picker, in one row above the numbers. */
function Filters({
  days,
  onDaysChange,
  regionId,
  onRegionChange,
}: {
  days: PeriodDays;
  onDaysChange: (days: PeriodDays) => void;
  regionId: string;
  onRegionChange: (regionId: string) => void;
}) {
  const regions = useApiData<ApiList<Region>>("/api/admin/regions");

  return (
    <div className="flex flex-col gap-4 sm:flex-row sm:items-end">
      <div className="flex flex-col gap-1.5 sm:w-96">
        <span aria-hidden="true" className="text-label font-semibold">
          Period
        </span>
        <SegmentedControl
          label="Period"
          options={PERIOD_OPTIONS}
          value={String(days)}
          onChange={(value) => onDaysChange(Number(value) as PeriodDays)}
        />
      </div>
      <div className="sm:w-64">
        <Select
          label="Region"
          value={regionId}
          disabled={!regions.data}
          // A failed region list only hides the choice; the numbers for all regions still show.
          hint={regions.error ? "Could not load regions" : undefined}
          onChange={(event) => onRegionChange(event.target.value)}
        >
          <option value="">All regions</option>
          {regions.data?.data.map((region) => (
            <option key={region.id} value={String(region.id)}>
              {region.name}
            </option>
          ))}
        </Select>
      </div>
    </div>
  );
}

/** The five usage tiles; the lead one is how many distributors are working. */
function UsageFigures({ usage }: { usage: UsageMetrics }) {
  const { active_distributors: active, attrition, sales } = usage;

  return (
    <Figures
      items={[
        {
          // A-29: active means screened at least one person, judged on the period's last day.
          label: "Active distributors, last 30 days",
          value: active.last_30_days.toLocaleString("en-GH"),
          note: `${active.last_7_days} in the last 7 days · ${active.registered} registered`,
        },
        {
          // A-30
          label: "Screenings per distributor per day",
          value: formatPerDay(usage.screenings.per_distributor_per_day),
          note: "On the days they screened",
        },
        {
          // A-31
          label: "People screened",
          value: usage.customers.unique_screened.toLocaleString("en-GH"),
          note: `${plural(usage.customers.registered, "new customer")} registered`,
        },
        {
          // A-32
          label: "Distributors who stopped",
          value: formatRate(attrition.rate),
          note:
            attrition.rate === null
              ? "No one was screening the month before"
              : `${attrition.lost} of ${attrition.active_before} screened no one in the last 30 days`,
        },
        {
          // A-33, D-29
          label: "Pairs sold",
          value: (sales.first_pair + sales.second_pair).toLocaleString("en-GH"),
          note: `${plural(sales.first_pair, "first pair")} · ${plural(sales.second_pair, "second pair")}`,
        },
      ]}
    />
  );
}
