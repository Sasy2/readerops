"use client";

import { useEffect, useState } from "react";
import { checkServerHealth, type ServerHealth } from "@readerops/core/api";

const LABELS: Record<ServerHealth | "checking", { text: string; dot: string }> =
  {
    checking: { text: "Checking server…", dot: "bg-border-strong" },
    online: { text: "Server: online", dot: "bg-success" },
    degraded: { text: "Server: having problems", dot: "bg-warning" },
    offline: { text: "Server: offline", dot: "bg-danger" },
  };

/**
 * Shows whether the API is reachable, from GET /api/health (#65). The text carries the
 * meaning; the coloured dot only repeats it, so it works for colour-blind users too.
 */
export function ServerStatus() {
  const [health, setHealth] = useState<ServerHealth | "checking">("checking");

  useEffect(() => {
    const controller = new AbortController();
    checkServerHealth(controller.signal)
      .then(setHealth)
      .catch(() => {
        // A cancelled check means the page closed; anything else (e.g. no API URL) is offline.
        if (!controller.signal.aborted) setHealth("offline");
      });
    return () => controller.abort();
  }, []);

  const { text, dot } = LABELS[health];
  return (
    <p
      role="status"
      className="inline-flex items-center gap-2 text-label text-ink-muted"
    >
      <span aria-hidden="true" className={`size-2.5 rounded-pill ${dot}`} />
      {text}
    </p>
  );
}
