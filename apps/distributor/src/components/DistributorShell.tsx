"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  createContext,
  useContext,
  useSyncExternalStore,
  type ComponentType,
  type ReactNode,
  type SVGProps,
} from "react";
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
import { firstName } from "@readerops/core/greeting";
import { initials } from "@/lib/customer";

type NavItem = {
  href: string;
  label: string;
  icon: ComponentType<SVGProps<SVGSVGElement>>;
  /** Pages reached from this tab, which keep it highlighted (What you owe opens from Profile). */
  includes?: string[];
};

/**
 * The five places a distributor goes (#90), in the order of their day: the screening sits in
 * the middle, where the thumb rests. Profile holds What you owe and Sign out. "Screen" opens
 * /test, which runs full screen with no navigation, because the test area must be plain white
 * (S-14).
 */
const NAV: NavItem[] = [
  { href: "/", label: "Home", icon: HomeIcon },
  { href: "/customers", label: "Customers", icon: PeopleIcon },
  { href: "/test", label: "Screen", icon: ScreeningIcon },
  { href: "/stock", label: "Stock", icon: BoxIcon },
  {
    href: "/profile",
    label: "Profile",
    icon: PersonIcon,
    includes: ["/credit"],
  },
];

const NameContext = createContext<string | null>(null);

/** The signed-in distributor's full name, or null when offline and not known yet. */
export function useDistributorName(): string | null {
  return useContext(NameContext);
}

/**
 * The distributor app's frame (#90), shown only to a signed-in distributor (DistributorGuard),
 * after the phone references: a white pill with the distributor's initials and first name, and
 * round icon buttons for the sync status and a new customer; the page; and a floating white pill
 * of round icon buttons at the bottom, within thumb reach on a 360px phone. Every target is at
 * least 48px.
 */
export function DistributorShell({
  name,
  children,
}: {
  name: string | null;
  children: ReactNode;
}) {
  return (
    <NameContext value={name}>
      <div className="flex flex-1 flex-col">
        <header className="mx-auto flex w-full max-w-reading items-center gap-2 px-gutter pt-[calc(0.75rem+env(safe-area-inset-top))]">
          <Link
            href="/profile"
            className="flex min-h-touch items-center gap-2.5 rounded-pill bg-surface py-1.5 pr-5 pl-1.5"
          >
            <span
              aria-hidden="true"
              className="flex size-10 shrink-0 items-center justify-center rounded-pill bg-accent-deep text-label font-semibold text-surface"
            >
              {name ? initials(name) : <PersonIcon className="size-5" />}
            </span>
            <span className="font-semibold">
              {name ? `Hi, ${firstName(name)}` : "Your profile"}
            </span>
          </Link>
          <div className="ml-auto flex items-center gap-2">
            <SyncStatus />
            <Link
              href="/customers"
              className={ROUND_BUTTON}
              aria-label="Find or add a customer"
            >
              <PlusIcon className="size-5" />
            </Link>
          </div>
        </header>

        {/* pb clears the floating bottom navigation and the phone's home bar. */}
        <main
          id="main"
          className="mx-auto flex w-full max-w-reading flex-1 flex-col gap-section px-gutter pt-4 pb-[calc(7rem+env(safe-area-inset-bottom))]"
        >
          {children}
        </main>

        <BottomNav />
      </div>
    </NameContext>
  );
}

/** A white circle holding one icon, as in the references' headers. */
const ROUND_BUTTON =
  "flex size-12 shrink-0 items-center justify-center rounded-pill bg-surface text-ink transition-colors hover:bg-accent-tint";

/** A plus, for "add a customer". */
function PlusIcon(props: SVGProps<SVGSVGElement>) {
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={2}
      strokeLinecap="round"
      aria-hidden="true"
      {...props}
    >
      <path d="M12 5v14M5 12h14" />
    </svg>
  );
}

/**
 * Sync status as a round button-shaped badge: a green tick when the server can be reached, an
 * amber cloud when not. A placeholder until the offline queue exists (#107): for now it only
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
      className={`flex size-12 shrink-0 items-center justify-center rounded-pill ${
        online ? "bg-surface text-success" : "bg-warning-tint text-warning"
      }`}
    >
      {online ? (
        <CheckIcon aria-hidden="true" className="size-5" />
      ) : (
        <OfflineIcon aria-hidden="true" className="size-5" />
      )}
      <span className="sr-only">{online ? "Up to date" : "Offline"}</span>
    </p>
  );
}

/**
 * A floating white pill of round icon buttons. The current place is a filled teal circle; the
 * others are light circles. Each has its name for screen readers and as a tooltip.
 */
function BottomNav() {
  const pathname = usePathname();

  return (
    <nav
      aria-label="Main"
      className="fixed inset-x-0 bottom-0 z-30 flex justify-center px-3 pb-[calc(1rem+env(safe-area-inset-bottom))]"
    >
      <ul className="flex items-center gap-2 rounded-pill bg-surface p-2">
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
                aria-label={label}
                title={label}
                className={`flex size-13 items-center justify-center rounded-pill transition-colors duration-200 ${
                  current
                    ? "bg-accent text-surface"
                    : "bg-canvas text-ink hover:bg-accent-tint"
                }`}
              >
                <Icon aria-hidden="true" className="size-6" />
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}
