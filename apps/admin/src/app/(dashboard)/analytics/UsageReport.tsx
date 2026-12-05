import { EmptyState } from "@readerops/ui/StateMessage";
import { formatDate } from "@readerops/core/formatDate";
import { Figures, Panel } from "@/components/admin/Page";
import {
  formatPerDay,
  formatRate,
  plural,
  type UsageMetrics,
} from "@/lib/usageMetrics";
import { DailyScreeningsChart } from "./DailyScreeningsChart";

/** The usage view (#113, A-29 to A-33): five tiles, then screenings per day. */
export function UsageReport({ usage }: { usage: UsageMetrics }) {
  return (
    <>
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
    </>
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
