"use client";

import {
  ChevronRight,
  PackageCheck,
  PackageMinus,
  Send,
  Wallet,
  type LucideIcon,
} from "lucide-react";
import Link from "next/link";
import type { ReactNode } from "react";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { LoadingState } from "@readerops/ui/StateMessage";
import type { Allocation } from "@readerops/core/allocation";
import type { ApiList, ApiPage } from "@readerops/core/api";
import { formatLensPower } from "@readerops/core/lensPower";
import { formatPesewas } from "@readerops/core/money";
import { referralReason, type Referral } from "@readerops/core/referral";
import type { CreditBalance } from "@/lib/credit";
import type { LowStock } from "@/lib/stock";

/** How many rows each short list shows before "View all". */
const PREVIEW_ROWS = 5;

/**
 * The admin dashboard's figures (#234), all from the server: low stock (A-22), allocations not
 * confirmed (A-20), overdue credit (A-65) and open referrals (A-45), then the referrals waiting
 * longest and the lens powers running low. It waits for every request, so nothing reads "all
 * clear" before the server has answered.
 */
export function AdminOverview() {
  const low = useApiData<ApiList<LowStock>>("/api/admin/stock/low");
  const unconfirmed = useApiData<ApiPage<Allocation>>(
    "/api/admin/allocations?status=pending",
  );
  const overdue = useApiData<ApiList<CreditBalance>>(
    "/api/admin/credit?overdue=true",
  );
  const referrals = useApiData<ApiPage<Referral>>(
    "/api/admin/referrals?status=open",
  );
  const loads = [low, unconfirmed, overdue, referrals];

  const error = loads.find((load) => load.error)?.error;
  if (error) {
    return (
      <Panel>
        <ApiDataError
          error={error}
          title="Could not load the dashboard"
          onRetry={() => loads.forEach((load) => load.reload())}
        />
      </Panel>
    );
  }
  if (!low.data || !unconfirmed.data || !overdue.data || !referrals.data) {
    return (
      <Panel>
        <LoadingState />
      </Panel>
    );
  }

  const lowRows = low.data.data;
  const overdueTotal = overdue.data.data.reduce(
    (sum, row) => sum + row.balance_pesewas,
    0,
  );
  const openReferrals = referrals.data.data;
  // The server lists open referrals longest waiting first (A-45).
  const longestWait = openReferrals[0]?.days_open;

  return (
    <>
      <section
        aria-label="Needs attention"
        className="grid grid-cols-2 gap-3 xl:grid-cols-4"
      >
        <Figure
          href="/stock"
          icon={PackageMinus}
          hue="apricot"
          label="Lens powers running low"
          count={lowRows.length}
          note={lowRows.length ? "Below the alert level" : "All stocked"}
        />
        <Figure
          href="/stock"
          icon={PackageCheck}
          hue="aqua"
          label="Allocations not confirmed"
          count={unconfirmed.data.meta.total}
          note={
            unconfirmed.data.meta.total
              ? "Waiting for the distributor"
              : "All confirmed"
          }
        />
        <Figure
          href="/credit"
          icon={Wallet}
          hue="lavender"
          label="Distributors overdue"
          count={overdue.data.data.length}
          note={
            overdue.data.data.length
              ? `${formatPesewas(overdueTotal)} overdue`
              : "Nobody overdue"
          }
        />
        <Figure
          href="/referrals"
          icon={Send}
          hue="teal"
          label="Open referrals"
          count={referrals.data.meta.total}
          note={
            longestWait === undefined
              ? "None open"
              : `Longest waiting ${days(longestWait)}`
          }
        />
      </section>

      <div className="grid gap-3 lg:grid-cols-2">
        <ListPanel
          title="Referrals waiting longest"
          href="/referrals"
          empty="No referrals are open."
        >
          {openReferrals.slice(0, PREVIEW_ROWS).map((referral) => (
            <Row
              key={referral.id}
              title={referral.customer.name ?? "Name removed"}
              detail={referralReason(referral.reason)}
              value={days(referral.days_open)}
              valueNote={referral.assignee?.full_name ?? "Not assigned"}
            />
          ))}
        </ListPanel>
        <ListPanel
          title="Running low"
          href="/stock"
          empty="Every distributor is above their alert levels."
        >
          {lowRows.slice(0, PREVIEW_ROWS).map((row) => (
            <Row
              key={`${row.distributor.id}-${row.lens_power}`}
              title={row.distributor.full_name}
              detail={`Lens power ${formatLensPower(row.lens_power)}`}
              value={`${row.quantity} left`}
              valueNote={`Alert at ${row.low_stock_threshold}`}
            />
          ))}
        </ListPanel>
      </div>
    </>
  );
}

function days(count: number): string {
  if (count === 0) return "today";
  return count === 1 ? "1 day" : `${count} days`;
}

function Panel({ children }: { children: ReactNode }) {
  return <div className="rounded-sheet glass p-5">{children}</div>;
}

/** Each figure's own colour, from the teal and its complements, so the four tell apart. */
const HUES = {
  apricot: "bg-apricot-tint text-[#a4521c]",
  aqua: "bg-aqua-tint text-accent",
  lavender: "bg-lavender-tint text-[#4652b0]",
  teal: "bg-accent-tint text-accent-deep",
};

/**
 * One figure: what it counts, the number, and a short note that turns amber when it needs
 * action and green when it does not. The whole panel opens the section that handles it.
 */
function Figure({
  href,
  icon: Icon,
  hue,
  label,
  count,
  note,
}: {
  href: string;
  icon: LucideIcon;
  hue: keyof typeof HUES;
  label: string;
  count: number;
  note: string;
}) {
  return (
    <Link
      href={href}
      className="group flex flex-col gap-4 rounded-sheet glass p-4 transition-colors duration-200 hover:bg-surface/85 sm:p-5"
    >
      <span className="flex items-start justify-between gap-2">
        <span className="text-label text-ink-muted">{label}</span>
        <span
          aria-hidden="true"
          className={`flex size-10 shrink-0 items-center justify-center rounded-card ${HUES[hue]}`}
        >
          <Icon className="size-5" />
        </span>
      </span>
      <span className="text-[2.5rem] leading-none font-semibold tracking-[-0.03em] tabular-nums">
        {count}
      </span>
      <span
        className={`self-start rounded-pill px-2.5 py-1 text-caption font-semibold ${
          count
            ? "bg-warning-tint text-warning"
            : "bg-success-tint text-success"
        }`}
      >
        {note}
      </span>
    </Link>
  );
}

/** A short list in a panel, with "View all" to the section, or a quiet line when empty. */
function ListPanel({
  title,
  href,
  empty,
  children,
}: {
  title: string;
  href: string;
  empty: string;
  children: ReactNode[];
}) {
  return (
    <section className="flex flex-col gap-3 rounded-sheet glass p-5">
      <div className="flex items-center justify-between gap-3">
        <h2 className="text-heading font-semibold">{title}</h2>
        <Link
          href={href}
          className="flex min-h-touch items-center gap-1 rounded-control pr-2 pl-3 text-label font-semibold text-accent transition-colors hover:bg-accent-tint"
        >
          View all
          <ChevronRight aria-hidden="true" className="size-4" />
        </Link>
      </div>
      {children.length ? (
        <ul className="flex flex-col gap-1">{children}</ul>
      ) : (
        <p className="rounded-card bg-surface/70 px-4 py-3.5 text-ink-muted">
          {empty}
        </p>
      )}
    </section>
  );
}

function Row({
  title,
  detail,
  value,
  valueNote,
}: {
  title: string;
  detail: string;
  value: string;
  valueNote: string;
}) {
  return (
    <li className="flex items-center gap-3 rounded-card bg-surface/70 px-4 py-3">
      <span className="flex min-w-0 flex-col">
        <span className="truncate font-semibold">{title}</span>
        <span className="truncate text-label text-ink-muted">{detail}</span>
      </span>
      <span className="ml-auto flex shrink-0 flex-col items-end">
        <span className="font-semibold tabular-nums">{value}</span>
        <span className="text-label text-ink-muted">{valueNote}</span>
      </span>
    </li>
  );
}
