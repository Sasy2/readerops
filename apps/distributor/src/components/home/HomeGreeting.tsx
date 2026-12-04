"use client";

import { firstName, partOfDay } from "@readerops/core/greeting";
import { useDistributorName } from "@/components/DistributorShell";

/**
 * The home's opening: today's date, a greeting by first name and, in the accent colour, what the
 * day is for. Rendered in the browser only (inside the guard), so the time is the phone's own.
 */
export function HomeGreeting() {
  const name = useDistributorName();
  const now = new Date();
  const part = partOfDay(now.getHours());

  return (
    <div className="flex flex-col gap-2 pt-2">
      <p className="text-label text-ink-muted">
        {now.toLocaleDateString("en-GH", {
          weekday: "long",
          day: "numeric",
          month: "long",
        })}
      </p>
      <h1 className="text-[2.25rem] leading-[1.1] font-semibold tracking-[-0.03em]">
        Good {part}
        {name ? `, ${firstName(name)}` : ""}
        <span className="block text-accent">Who reads up close today?</span>
      </h1>
    </div>
  );
}
