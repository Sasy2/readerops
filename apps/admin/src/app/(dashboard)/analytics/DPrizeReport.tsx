import { EmptyState } from "@readerops/ui/StateMessage";
import { formatDate } from "@readerops/core/formatDate";
import { Panel } from "@/components/admin/Page";
import {
  outcomeRows,
  partOf,
  type DPrizeMetrics,
  type OutcomeRow,
} from "@/lib/dprizeMetrics";
import { formatRate } from "@/lib/usageMetrics";

type Row = { label: string; value: string; note?: string };

/**
 * The D-Prize report view (#114, A-34): the funder's numbers as a report sheet, one panel per
 * group with labelled values, so an admin can copy them into the report. People by outcome is
 * the one chart, because there comparing sizes helps.
 */
export function DPrizeReport({ metrics }: { metrics: DPrizeMetrics }) {
  const {
    period,
    delivery_points: points,
    distributors_trained: trained,
    hub_attrition: attrition,
    demand_building: demand,
    screenings,
    sales,
    referrals,
  } = metrics;
  const count = (value: number) => value.toLocaleString("en-GH");

  return (
    <>
      <p className="text-label text-ink-muted">
        Report for {formatDate(period.from)} to {formatDate(period.to)}
      </p>
      <div className="grid gap-section lg:grid-cols-2">
        <ReportPanel
          id="dprize-points"
          title="Delivery points"
          rows={[
            {
              label: "Open",
              value: count(points.open),
              note: "Distributors trained and able to sell",
            },
            {
              label: "Selling",
              value: count(points.selling),
              note: "Sold at least one pair in these days",
            },
          ]}
        />
        <ReportPanel
          id="dprize-distributors"
          title="Distributors"
          rows={[
            { label: "Trained in these days", value: count(trained.in_period) },
            { label: "Trained to date", value: count(trained.to_date) },
            {
              label: "Stopped",
              value: formatRate(attrition.rate),
              // The server's definition (config/metrics.php), shown so the number can be read right.
              note:
                attrition.rate === null
                  ? `No one trained ${attrition.stopped_after_days}+ days ago yet`
                  : `${partOf(attrition.stopped, attrition.trained)} trained ${attrition.stopped_after_days}+ days ago: account closed, or no screening in ${attrition.stopped_after_days} days`,
            },
          ]}
        />
        <ReportPanel
          id="dprize-demand"
          title="Demand building"
          rows={[
            { label: "Outreach activities", value: count(demand.activities) },
            {
              label: "People reached by outreach",
              value: count(demand.activity_people_reached),
              note: "Estimated by whoever logged each activity",
            },
            {
              label: "SMS sent",
              value: count(demand.sms_sent),
              note: "Messages inviting customers to buy",
            },
            {
              label: "People reached by SMS",
              value: count(demand.sms_people_reached),
            },
          ]}
        />
        <ReportPanel
          id="dprize-sales"
          title="Sales and referrals"
          rows={[
            { label: "People who bought", value: count(sales.people) },
            { label: "First pairs sold", value: count(sales.first_pair) },
            { label: "Second pairs sold", value: count(sales.second_pair) },
            { label: "Referrals made", value: count(referrals.made) },
            {
              label: "Referrals completed",
              value: count(referrals.completed),
              note: `${partOf(referrals.completed, referrals.made)} made in these days`,
            },
          ]}
        />
        <Panel
          id="dprize-screenings"
          title="Near vision screenings"
          description={`${count(screenings.total)} screenings of ${count(screenings.people)} people. Each person counts once, by their latest result.`}
          className="lg:col-span-2"
        >
          {screenings.people === 0 ? (
            <EmptyState
              title="No one screened in these days"
              message="Try a longer period or another region."
            />
          ) : (
            <OutcomeBars rows={outcomeRows(screenings)} />
          )}
        </Panel>
      </div>
    </>
  );
}

/** One group of the report: labelled numbers, one per row. */
function ReportPanel({
  id,
  title,
  rows,
}: {
  id: string;
  title: string;
  rows: Row[];
}) {
  return (
    <Panel id={id} title={title}>
      <dl className="flex flex-col">
        {rows.map((row) => (
          <div
            key={row.label}
            className="grid grid-cols-[1fr_auto] items-baseline gap-x-4 gap-y-0.5 border-t border-border py-3 first:border-t-0 first:pt-0"
          >
            <dt className="font-semibold">{row.label}</dt>
            <dd className="text-heading font-semibold tabular-nums">
              {row.value}
            </dd>
            {row.note && (
              <dd className="col-start-1 text-label text-ink-muted">
                {row.note}
              </dd>
            )}
          </div>
        ))}
      </dl>
    </Panel>
  );
}

/**
 * People by outcome as horizontal bars. One colour: the label names each bar and the text
 * gives the number, so the bar only shows size.
 */
function OutcomeBars({ rows }: { rows: OutcomeRow[] }) {
  return (
    <ul className="flex flex-col gap-4">
      {rows.map((row) => (
        <li key={row.key} className="flex flex-col gap-1.5">
          <div className="flex items-baseline justify-between gap-4">
            <span>{row.label}</span>
            <span className="shrink-0 tabular-nums">
              <span className="font-semibold">
                {row.people.toLocaleString("en-GH")}
              </span>
              <span className="text-ink-muted"> · {formatRate(row.share)}</span>
            </span>
          </div>
          <div
            aria-hidden="true"
            className="h-2.5 overflow-hidden rounded-[4px] bg-accent-tint"
          >
            {row.people > 0 && (
              <div
                className="h-full rounded-[4px] bg-accent"
                style={{ width: `max(4px, ${row.share * 100}%)` }}
              />
            )}
          </div>
        </li>
      ))}
    </ul>
  );
}
