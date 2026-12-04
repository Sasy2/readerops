"use client";

import { useCallback, useEffect, useState } from "react";
import { ApiError, apiRequest } from "@readerops/core/api";
import { apiErrorMessage } from "@readerops/core/apiErrorMessage";
import { Button } from "./Button";
import { ErrorState, OfflineState } from "./StateMessage";

type Result<T> = { key: string; data?: T; error?: unknown };

/**
 * Loads `path` with GET when a screen opens, for pages that read from the API.
 *
 * `loading` is true until the first answer and again after `reload()`; meanwhile `data` keeps
 * the last answer, so a refresh after a save does not blank the page. `error` is set only when
 * the latest request failed. The request is cancelled if the screen closes or `path` changes.
 */
export function useApiData<T>(path: string) {
  const [attempt, setAttempt] = useState(0);
  const [result, setResult] = useState<Result<T> | null>(null);
  const key = `${attempt}:${path}`;

  useEffect(() => {
    const controller = new AbortController();
    apiRequest<T>(path, { signal: controller.signal })
      .then((data) => setResult({ key, data }))
      .catch((error: unknown) => {
        if (!controller.signal.aborted) setResult({ key, error });
      });
    return () => controller.abort();
  }, [path, key]);

  const reload = useCallback(() => setAttempt((count) => count + 1), []);
  const current = result?.key === key;

  return {
    data: result?.data,
    loading: !current,
    error: current ? result.error : undefined,
    reload,
  };
}

/**
 * The error or offline screen for a failed load, with "Try again". A lost connection shows the
 * offline state; anything else says what went wrong in the shared toast's words (#65).
 */
export function ApiDataError({
  error,
  onRetry,
  title,
}: {
  error: unknown;
  onRetry: () => void;
  /** What could not load, e.g. "Could not load stock". */
  title?: string;
}) {
  const action = (
    <Button variant="tinted" onClick={onRetry}>
      Try again
    </Button>
  );

  if (error instanceof ApiError && error.code === "network_error") {
    return <OfflineState action={action} />;
  }
  return (
    <ErrorState
      title={title}
      message={apiErrorMessage(error)}
      action={action}
    />
  );
}
