"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  useSyncExternalStore,
  type ComponentType,
  type ReactNode,
  type SVGProps,
} from "react";
import { BrandMark } from "@readerops/ui/BrandMark";
import {
  BoxIcon,
  CheckIcon,
  HomeIcon,
  OfflineIcon,
  PeopleIcon,
  PersonIcon,
  ScreeningIcon,
} from "@readerops/ui/icons";
import {
  getConnectivity,
  subscribeToConnectivity,
} from "@readerops/core/connectivity";

type NavItem = {
  href: string;
  label: string;
  icon: ComponentType<SVGProps<SVGSVGElement>>;
  /** Pages reached from this tab, which keep it highlighted (Earnings opens from Profile). */
  includes?: string[];
};

/**
 * The five places a distributor goes (#90), in the order of their day: the screening sits in
 * the middle, where the thumb rests. Profile holds Earnings and Sign out. "Screen" opens /test, which runs full screen with no
 * navigation, because the test area must be plain white (S-14).
 */
const NAV: NavItem[] = [
  { href: "/", label: "Home", icon: HomeIcon, includes: ["/referrals"] },
  { href: "/customers", label: "Customers", icon: PeopleIcon },
  { href: "/test", label: "Screen", icon: ScreeningIcon },
  { href: "/stock", label: "Stock", icon: BoxIcon },
  {
    href: "/profile",
    label: "Profile",
    icon: PersonIcon,
    includes: ["/earnings", "/credit"],
  },
];

/**
 * The distributor app's frame (#90), shown only to a signed-in distributor (DistributorGuard):
 * a header with sync status, the page, and a bottom navigation within thumb reach
 * on a 360px phone. Every target is at least 48px (`min-h-touch`).
 */
export function DistributorShell({ children }: { children: ReactNode }) {
  return (
    <div className="flex flex-1 flex-col">
      <header className="border-b border-border bg-surface">
        <div className="mx-auto flex min-h-14 w-full max-w-reading items-center gap-2.5 px-gutter">
          <BrandMark size={28} />
          <p className="text-heading font-semibold">ReaderOps</p>
          <div className="ml-auto flex items-center gap-1">
            <SyncStatus />
          </div>
        </div>
      </header>

      {/* pb clears the fixed bottom navigation and the phone's home bar. */}
      <main
        id="main"
        className="mx-auto flex w-full max-w-reading flex-1 flex-col gap-section px-gutter pt-section pb-[calc(var(--spacing-touch-lg)+var(--spacing-section)+env(safe-area-inset-bottom))]"
      >
        {children}
      </main>

      <BottomNav />
    </div>
  );
}

/**
 * Sync status badge. A placeholder until the offline queue exists (#107): for now it only
 * says whether the phone can reach the server. TODO(#107): show "N waiting" from the queue.
 */
function SyncStatus() {
  // The server render assumes online; the browser corrects it after hydration.
  const connectivity = useSyncExternalStore(
    subscribeToConnectivity,
    getConnectivity,
    () => "online" as const,
  );
  const online = connectivity === "online";

  return (
    <p
      role="status"
      className={`flex items-center gap-1.5 rounded-pill px-2.5 py-1 text-label font-semibold ${
        online ? "bg-success-tint text-success" : "bg-warning-tint text-warning"
      }`}
    >
      {online ? (
        <CheckIcon className="size-4 shrink-0" />
      ) : (
        <OfflineIcon className="size-4 shrink-0" />
      )}
      {online ? "Up to date" : "Offline"}
    </p>
  );
}

function BottomNav() {
  const pathname = usePathname();

  return (
    <nav
      aria-label="Main"
      className="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)]"
    >
      <ul className="mx-auto grid w-full max-w-reading grid-cols-5">
        {NAV.map(({ href, label, icon: Icon, includes = [] }) => {
          // "/" is a prefix of every path, so Home matches exactly, plus its own includes.
          const current =
            (href === "/" ? includes : [href, ...includes]).some((path) =>
              pathname.startsWith(path),
            ) ||
            (href === "/" && pathname === "/");
          return (
            <li key={href}>
              <Link
                href={href}
                aria-current={current ? "page" : undefined}
                className={`flex min-h-touch-lg flex-col items-center justify-center gap-1 text-caption transition-colors ${
                  current
                    ? "font-semibold text-accent"
                    : "text-ink-muted hover:text-ink"
                }`}
              >
                <Icon className="size-6" />
                {label}
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}
