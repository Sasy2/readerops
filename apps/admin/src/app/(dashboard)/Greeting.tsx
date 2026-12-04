"use client";

import { Moon, Sun, Sunrise } from "lucide-react";
import { useAdminUser } from "@/components/admin/AdminShell";
import { firstName, partOfDay } from "@/lib/greeting";

const ICONS = { morning: Sunrise, afternoon: Sun, evening: Moon };

/**
 * The dashboard's opening: today's date, a greeting by first name and, in a teal-to-indigo blend,
 * what the page is for. Rendered in the browser only (inside the admin guard), so the time of
 * day is the admin's own.
 */
export function Greeting() {
  const user = useAdminUser();
  const now = new Date();
  const part = partOfDay(now.getHours());
  const Icon = ICONS[part];

  return (
    <div className="flex flex-col gap-2">
      <p className="flex items-center gap-2 text-body text-ink-muted">
        <Icon aria-hidden="true" className="size-5" />
        {now.toLocaleDateString("en-GH", {
          weekday: "long",
          day: "numeric",
          month: "long",
        })}
      </p>
      <h1 className="text-[2.25rem] leading-tight font-semibold tracking-[-0.025em] sm:text-[2.75rem]">
        Good {part}, {firstName(user.full_name)}
        <span className="block bg-linear-to-r from-accent via-[#13807d] to-[#4652b0] bg-clip-text text-transparent">
          Here is what needs you today.
        </span>
      </h1>
    </div>
  );
}
