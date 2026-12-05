"use client";

import { Download } from "lucide-react";
import { useState, type ReactNode } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { SegmentedControl } from "@readerops/ui/SegmentedControl";
import { Select } from "@readerops/ui/Select";
import { LoadingState } from "@readerops/ui/StateMessage";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { apiDownload, type ApiList } from "@readerops/core/api";
import { todayIso } from "@readerops/core/formatDate";
import { saveFile } from "@readerops/core/saveFile";
import { PageHeader } from "@/components/admin/Page";
import type { DPrizeMetrics } from "@/lib/dprizeMetrics";
import type { Region } from "@/lib/regions";
import {
  PERIOD_DAYS,
  metricsCsv,
  metricsPath,
  type MetricsView,
  type PeriodDays,
  type UsageMetrics,
} from "@/lib/usageMetrics";
import { DPrizeReport } from "./DPrizeReport";
import { UsageReport } from "./UsageReport";

const VIEW_OPTIONS: { value: MetricsView; label: string }[] = [
  { value: "usage", label: "Usage" },
  { value: "dprize", label: "D-Prize report" },
];

const PERIOD_OPTIONS = PERIOD_DAYS.map((days) => ({
  value: String(days),
  label: `Last ${days} days`,
}));

/**
 * The analytics page: which view (usage #113 or the D-Prize report #114), the period and
 * region they share, that view's numbers, and a CSV of exactly what is shown (#116).
 */
export function Analytics() {
  const [today] = useState(() => todayIso());
  const [view, setView] = useState<MetricsView>("usage");
  const [days, setDays] = useState<PeriodDays>(30);
  const [regionId, setRegionId] = useState("");
  const path = metricsPath(view, days, today, regionId);

  return (
    <>
      <PageHeader
        section="analytics"
        title="Analytics"
        description="How the programme is doing, and the numbers for the D-Prize report."
        actions={<CsvButton {...metricsCsv(view, days, today, regionId)} />}
      />
      <div className="sm:w-80">
        <SegmentedControl
          label="View"
          options={VIEW_OPTIONS}
          value={view}
          onChange={setView}
        />
      </div>
      <Filters
        days={days}
        onDaysChange={setDays}
        regionId={regionId}
        onRegionChange={setRegionId}
      />
      {/* Keyed by view: each view starts empty, so one never draws the other's numbers. */}
      {view === "usage" ? (
        <MetricsLoader<UsageMetrics> key="usage" path={path}>
          {(usage) => <UsageReport usage={usage} />}
        </MetricsLoader>
      ) : (
        <MetricsLoader<DPrizeMetrics> key="dprize" path={path}>
          {(metrics) => <DPrizeReport metrics={metrics} />}
        </MetricsLoader>
      )}
    </>
  );
}

/**
 * A-35: downloads the shown view, period and region as the server's `metric,value` CSV. It
 * needs the bearer token, so it fetches the file (`apiDownload`) rather than linking to it.
 */
function CsvButton({ path, filename }: { path: string; filename: string }) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [downloading, setDownloading] = useState(false);

  async function download() {
    if (downloading) return;
    setDownloading(true);
    try {
      saveFile(await apiDownload(path), filename);
      showToast("CSV downloaded");
    } catch (error) {
      showApiError(error);
    } finally {
      setDownloading(false);
    }
  }

  return (
    <Button
      variant="tinted"
      icon={<Download className="size-5" />}
      loading={downloading}
      onClick={download}
      className="sm:w-auto"
    >
      Download CSV
    </Button>
  );
}

/**
 * Loads one metric view. The first load shows a loading state; after that, a new period or
 * region keeps the last numbers on screen, dimmed, until the new ones arrive.
 */
function MetricsLoader<T>({
  path,
  children,
}: {
  path: string;
  children: (data: T) => ReactNode;
}) {
  const metrics = useApiData<{ data: T }>(path);

  if (metrics.error) {
    return (
      <div className="rounded-sheet glass py-6">
        <ApiDataError
          title="Could not load the numbers"
          error={metrics.error}
          onRetry={metrics.reload}
        />
      </div>
    );
  }
  if (!metrics.data) {
    return (
      <div className="rounded-sheet glass py-6">
        <LoadingState title="Loading the numbers…" />
      </div>
    );
  }
  return (
    <div
      aria-busy={metrics.loading}
      className={`flex flex-col gap-section transition-opacity ${metrics.loading ? "opacity-60" : ""}`}
    >
      {children(metrics.data.data)}
    </div>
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
