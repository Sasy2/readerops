"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { apiRequest } from "@readerops/core/api";
import {
  nextVersion,
  toBody,
  toForm,
  type ProtocolVersion,
} from "@/lib/protocol";

/**
 * A-12: start a new draft as a copy of `source`, numbered one minor step above every version so
 * far, then open it in the editor. Published versions never change (A-68), so this is the only
 * way to change the protocol.
 */
export function useCreateDraft() {
  const router = useRouter();
  const showToast = useToast();
  const showApiError = useApiErrorToast();
  const [creating, setCreating] = useState(false);

  async function createDraft(source: ProtocolVersion, all: string[]) {
    if (creating) return;
    setCreating(true);
    try {
      const version = nextVersion(all);
      const { data } = await apiRequest<{ data: ProtocolVersion }>(
        "/api/admin/protocol-versions",
        { method: "POST", body: { ...toBody(toForm(source)), version } },
      );
      showToast(`Draft ${data.version} created from ${source.version}`);
      router.push(`/protocol/${data.id}`);
    } catch (error) {
      showApiError(error);
      setCreating(false);
    }
  }

  return { createDraft, creating };
}
