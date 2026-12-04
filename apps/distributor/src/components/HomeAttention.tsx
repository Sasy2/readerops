"use client";

import { AttentionList } from "@readerops/ui/AttentionList";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { LoadingState } from "@readerops/ui/StateMessage";
import { AlertIcon, BoxIcon } from "@readerops/ui/icons";
import type { Allocation } from "@readerops/core/allocation";
import type { ApiList, ApiPage } from "@readerops/core/api";
import { formatLensPower } from "@readerops/core/lensPower";
import { lowStock, type HeldStock } from "@/lib/myStock";

/**
 * The home's "Needs attention" (#234): deliveries to confirm (D-23) and low stock (D-25), both
 * from the server and both opening /stock. It waits for both, so "Nothing needs attention" is
 * never said before the server has answered.
 */
export function HomeAttention() {
  const deliveries = useApiData<ApiPage<Allocation>>(
    "/api/distributor/allocations?status=pending",
  );
  const stock = useApiData<ApiList<HeldStock>>("/api/distributor/stock");

  const error = deliveries.error ?? stock.error;
  if (error) {
    return (
      <ApiDataError
        error={error}
        title="Could not load what needs attention"
        onRetry={() => {
          deliveries.reload();
          stock.reload();
        }}
      />
    );
  }
  if (!deliveries.data || !stock.data) return <LoadingState />;

  const low = lowStock(stock.data.data);
  const lowest = low[0];

  return (
    <AttentionList
      items={[
        {
          icon: <BoxIcon className="size-5" />,
          count: deliveries.data.meta.total,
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
      ]}
    />
  );
}
