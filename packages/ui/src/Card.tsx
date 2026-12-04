import type { HTMLAttributes } from "react";

/** White panel on the canvas, for grouping one piece of content (a customer, a stock line). */
export function Card({
  className = "",
  ...props
}: HTMLAttributes<HTMLDivElement>) {
  return (
    <div
      className={`rounded-card border border-border bg-surface p-gutter shadow-card ${className}`}
      {...props}
    />
  );
}
