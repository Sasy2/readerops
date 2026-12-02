import Link from "next/link";
import { BrandMark } from "@/components/BrandMark";
import { ServerStatus } from "@/components/ServerStatus";
import { ChevronRightIcon } from "@/components/ui/icons";

const LINKS = [
  { href: "/app", label: "Distributor app" },
  { href: "/admin", label: "Admin dashboard" },
];

/**
 * Home: a testing page until sign-in exists. Real users never choose a role: admins create
 * accounts, and #84 sends each person to their side after sign-in, replacing this page.
 */
export default function Home() {
  return (
    <main
      id="main"
      className="mx-auto flex w-full max-w-reading flex-1 flex-col justify-center gap-6 px-gutter py-section"
    >
      <div className="flex items-center gap-3">
        <BrandMark size={40} />
        <h1 className="text-title font-semibold">ReaderOps</h1>
      </div>

      <nav aria-label="Open a side of the app">
        <ul className="divide-y divide-border overflow-hidden rounded-card border border-border bg-surface">
          {LINKS.map(({ href, label }) => (
            <li key={href}>
              <Link
                href={href}
                className="flex min-h-touch items-center justify-between gap-3 px-4 py-3 text-body font-semibold transition-colors hover:bg-surface-hover active:bg-surface-hover"
              >
                {label}
                <ChevronRightIcon className="size-5 shrink-0 text-ink-subtle" />
              </Link>
            </li>
          ))}
        </ul>
      </nav>

      <div className="flex flex-col gap-2">
        <p className="text-label text-ink-muted">
          For testing only. After sign-in is added, each person goes straight to
          their own side.
        </p>
        <ServerStatus />
      </div>
    </main>
  );
}
