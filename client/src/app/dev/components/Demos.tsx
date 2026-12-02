"use client";

import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { ToastProvider, useToast } from "@/components/ui/Toast";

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

function ToastButtons() {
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

/** Toast buttons wrapped in their own provider, so the demo works without a root provider. */
export function ToastDemo() {
  return (
    <ToastProvider>
      <ToastButtons />
    </ToastProvider>
  );
}
