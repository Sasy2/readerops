import Link from "next/link";
import { ChevronLeft } from "lucide-react";
import type { ReactNode } from "react";

/** The way back to a list from one of its pages, at the top left where people look for it. */
export function BackLink({
  href,
  children,
}: {
  href: string;
  children: ReactNode;
}) {
  return (
    <Link
      href={href}
      className="-ml-2 flex min-h-touch w-fit items-center gap-1 rounded-control pr-4 pl-2 text-label font-semibold text-accent hover:bg-accent-tint"
    >
      <ChevronLeft aria-hidden="true" className="size-5" />
      {children}
    </Link>
  );
}
