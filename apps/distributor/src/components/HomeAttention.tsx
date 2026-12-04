"use client";

import { AttentionList } from "@readerops/ui/AttentionList";
import { useApiData } from "@readerops/ui/ApiData";
import { AlertIcon, BoxIcon, PeopleIcon, SyncIcon } from "@readerops/ui/icons";
import type { Allocation } from "@readerops/core/allocation";
import type { ApiList, ApiPage } from "@readerops/core/api";
import { formatLensPower } from "@readerops/core/lensPower";
import { lowStock, type HeldStock } from "@/lib/myStock";

/**
 * The home's "Needs attention". Deliveries to confirm (D-23) and low stock (D-25) come from the
 * server and open /stock; referrals open /referrals (#111). Until they load, or if they fail (offline), they are left out rather
 * than blocking the home: /stock shows the error. Referrals and records waiting are still
 * sample counts passed in (#111, #107).
 */
export function HomeAttention({
  referralsToFollowUp,
  waitingToSync,
}: {
  referralsToFollowUp: number;
  waitingToSync: number;
}) {
  const deliveries = useApiData<ApiPage<Allocation>>(
    "/api/distributor/allocations?status=pending",
  );
  const stock = useApiData<ApiList<HeldStock>>("/api/distributor/stock");
  const low = lowStock(stock.data?.data ?? []);
  const lowest = low[0];

  return (
    <AttentionList
      items={[
        {
          icon: <BoxIcon className="size-5" />,
          count: deliveries.data?.meta.total ?? 0,
          label: {
            one: "stock delivery to confirm",
            other: "stock deliveries to confirm",
          },
          href: "/stock",
        },
        {
          icon: <AlertIcon className="size-5" />,
          count: low.length,
          label: {
            one: "lens power running low",
            other: "lens powers running low",
          },
          detail:
            lowest &&
            `${formatLensPower(lowest.lens_power)}: ${lowest.quantity} left`,
          tone: "warning",
          href: "/stock",
        },
        {
          icon: <PeopleIcon className="size-5" />,
          count: referralsToFollowUp,
          label: {
            one: "referred customer to follow up",
            other: "referred customers to follow up",
          },
          href: "/referrals",
        },
        {
          icon: <SyncIcon className="size-5" />,
          count: waitingToSync,
          label: {
            one: "record not sent yet",
            other: "records not sent yet",
          },
          detail: "They send when you are online.",
        },
      ]}
    />
  );
}
