"use client";

import { useCallback } from "react";
import { useToast } from "@/components/ui/Toast";
import { apiErrorMessage } from "@/lib/apiErrorMessage";

/**
 * Returns `showApiError(error)`: the one consistent toast for any failed API call (#65).
 * Use it in a catch block. For field errors (validation_failed), show `error.details`
 * next to the fields instead.
 */
export function useApiErrorToast() {
  const showToast = useToast();
  return useCallback(
    (error: unknown) => showToast(apiErrorMessage(error), "danger"),
    [showToast],
  );
}
