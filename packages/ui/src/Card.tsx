import type { HTMLAttributes } from "react";

/**
 * White panel on the mist canvas, for grouping one piece of content (a customer, a stock line).
 * Separated by space, never by a border or shadow.
 */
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
