"use client";

import { AttentionList } from "@readerops/ui/AttentionList";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { LoadingState } from "@readerops/ui/StateMessage";
import {
  AlertIcon,
  BoxIcon,
  PeopleIcon,
  WalletIcon,
} from "@readerops/ui/icons";
import type { Allocation } from "@readerops/core/allocation";
import type { ApiList, ApiPage } from "@readerops/core/api";
import { formatPesewas } from "@readerops/core/money";
import type { Referral } from "@readerops/core/referral";
import type { CreditBalance } from "@/lib/credit";
import type { LowStock } from "@/lib/stock";

/**
 * The admin home's "Needs attention" (#234), every count from the server: low stock (A-22),
 * allocations not confirmed (A-20), overdue credit (A-65) and open referrals (A-45). It waits
 * for all four, so "Nothing needs attention" is never said before the server has answered.
 */
export function AdminAttention() {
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
      <ApiDataError
        error={error}
        title="Could not load what needs attention"
        onRetry={() => loads.forEach((load) => load.reload())}
      />
    );
  }
  if (!low.data || !unconfirmed.data || !overdue.data || !referrals.data) {
    return <LoadingState />;
  }

  const overdueTotal = overdue.data.data.reduce(
    (sum, row) => sum + row.balance_pesewas,
    0,
  );

  return (
    <AttentionList
      className="md:grid-cols-2"
      items={[
        {
          icon: <AlertIcon className="size-5" />,
          count: low.data.data.length,
          label: {
            one: "lens power running low",
            other: "lens powers running low",
          },
          tone: "warning",
          href: "/stock",
        },
        {
          icon: <BoxIcon className="size-5" />,
          count: unconfirmed.data.meta.total,
          label: {
            one: "allocation not confirmed",
            other: "allocations not confirmed",
          },
          href: "/stock",
        },
        {
          icon: <WalletIcon className="size-5" />,
          count: overdue.data.data.length,
          label: {
            one: "distributor with overdue credit",
            other: "distributors with overdue credit",
          },
          detail: `${formatPesewas(overdueTotal)} overdue`,
          tone: "warning",
          href: "/credit",
        },
        {
          icon: <PeopleIcon className="size-5" />,
          count: referrals.data.meta.total,
          label: { one: "open referral", other: "open referrals" },
          href: "/referrals",
        },
      ]}
    />
  );
}
