"use client";

import { useCallback, useEffect, useState } from "react";
import { apiRequest, type ApiPage } from "@readerops/core/api";
import type { Distributor } from "./distributors";

/**
 * Every distributor, for a "choose a distributor" picker (allocations, returns, referrals). The
 * list is paginated (50 a page), so this reads every page. Sorted by name, as the server sends it.
 */
export function useDistributorOptions() {
  const [distributors, setDistributors] = useState<Distributor[]>();
  const [error, setError] = useState<unknown>();
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    async function loadAll() {
      const all: Distributor[] = [];
      for (let page = 1, last = 1; page <= last; page++) {
        const result = await apiRequest<ApiPage<Distributor>>(
          `/api/admin/distributors?page=${page}`,
          { signal: controller.signal },
        );
        all.push(...result.data);
        last = result.meta.last_page;
      }
      return all;
    }
    loadAll()
      .then((all) => {
        setError(undefined);
        setDistributors(all);
      })
      .catch((failure: unknown) => {
        if (!controller.signal.aborted) setError(failure);
      });
    return () => controller.abort();
  }, [attempt]);

  const reload = useCallback(() => {
    setError(undefined);
    setAttempt((count) => count + 1);
  }, []);

  return { distributors, error, reload };
}
