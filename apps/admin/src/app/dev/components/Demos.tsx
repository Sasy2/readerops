"use client";

import { useState } from "react";
import { Button } from "@readerops/ui/Button";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { apiRequest } from "@readerops/core/api";

/** A button that shows its loading state for two seconds after a tap. */
export function LoadingButtonDemo() {
  const [saving, setSaving] = useState(false);

  function save() {
    setSaving(true);
    setTimeout(() => setSaving(false), 2000);
  }

  return (
    <Button loading={saving} onClick={save}>
      {saving ? "Saving…" : "Save customer"}
    </Button>
  );
}

/** Toast buttons. The ToastProvider is in the root layout. */
export function ToastDemo() {
  const showToast = useToast();
  return (
    <div className="flex flex-col gap-3">
      <Button onClick={() => showToast("Customer saved")}>
        Show success toast
      </Button>
      <Button
        variant="tinted"
        onClick={() => showToast("Sync started", "info")}
      >
        Show info toast
      </Button>
      <Button
        variant="tinted"
        onClick={() => showToast("Sync will retry later", "warning")}
      >
        Show warning toast
      </Button>
    </div>
  );
}

/** Calls an API route that does not exist, to show the real error toast (#65). */
export function ApiErrorDemo() {
  const showApiError = useApiErrorToast();
  const [loading, setLoading] = useState(false);

  async function callMissingRoute() {
    setLoading(true);
    try {
      await apiRequest("/api/this-route-does-not-exist");
    } catch (error) {
      showApiError(error);
    } finally {
      setLoading(false);
    }
  }

  return (
    <Button variant="tinted" loading={loading} onClick={callMissingRoute}>
      Call a missing API route
    </Button>
  );
}
