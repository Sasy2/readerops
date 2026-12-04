"use client";

import {
  LayoutDashboard,
  LogOut,
  Menu,
  X,
  type LucideIcon,
} from "lucide-react";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import {
  createContext,
  useContext,
  useEffect,
  useRef,
  type MouseEvent,
  type ReactNode,
} from "react";
import { BrandMark } from "@readerops/ui/BrandMark";
import { signOut, type Me } from "@readerops/core/auth";
import {
  ADMIN_MENU_GROUPS,
  ADMIN_SECTIONS,
  isAdminSection,
} from "./adminSections";

export const ADMIN_SIGN_IN_PATH = "/sign-in";

const AdminUserContext = createContext<Me | null>(null);

/** The signed-in admin, for pages inside the shell (the dashboard greets them by name). */
export function useAdminUser(): Me {
  const user = useContext(AdminUserContext);
  if (!user)
    throw new Error("useAdminUser is only for pages inside AdminShell");
  return user;
}

/**
 * The frame every admin page lives in (#87, X-19: 360 to 1920px).
 *
 * The page sits on the mist canvas; the sidebar is a deep-teal panel and the content is white
 * panels, separated by space rather than borders or shadows. From 1024px the sidebar is always visible:
 * hidden navigation is found about half as often, and worst on desktop (NN/g). Below that, the
 * frosted top bar has a labelled "Menu" button that opens the same menu in a native <dialog>:
 * showModal() keeps focus inside, makes the page behind inert, closes on Escape or the Android
 * back gesture, and returns focus to the button.
 */
export function AdminShell({
  user,
  children,
}: {
  user: Me;
  children: ReactNode;
}) {
  const drawer = useRef<HTMLDialogElement>(null);
  const pathname = usePathname();

  // Close the drawer once a page has been chosen.
  useEffect(() => {
    drawer.current?.close();
  }, [pathname]);

  // A tap on the dimmed area outside the panel closes it (the click lands on the dialog itself).
  function closeOnBackdrop(event: MouseEvent<HTMLDialogElement>) {
    if (event.target === event.currentTarget) event.currentTarget.close();
  }

  return (
    <AdminUserContext value={user}>
      <div className="flex flex-1 bg-canvas">
        <aside className="sticky top-0 hidden h-dvh w-72 shrink-0 p-3 pr-0 lg:block">
          <div className="flex h-full flex-col rounded-sheet bg-accent-deep text-surface [&_:focus-visible]:outline-surface">
            <div className="flex min-h-16 items-center px-5">
              <Brand onDark />
            </div>
            <AdminMenu user={user} />
          </div>
        </aside>

        <div className="flex min-w-0 flex-1 flex-col">
          <TopBar onOpenMenu={() => drawer.current?.showModal()} />

          <main
            id="main"
            className="mx-auto flex w-full max-w-shell flex-1 flex-col gap-section px-3 pt-4 pb-section sm:px-6 lg:pt-6"
          >
            {children}
          </main>
        </div>

        <dialog
          ref={drawer}
          aria-label="Admin menu"
          onClick={closeOnBackdrop}
          className="m-0 h-dvh max-h-none w-80 max-w-[85vw] bg-transparent p-3 text-ink backdrop:bg-ink/30 backdrop:backdrop-blur-sm lg:hidden"
        >
          <div className="flex h-full flex-col rounded-sheet bg-accent-deep text-surface [&_:focus-visible]:outline-surface">
            <div className="flex min-h-16 items-center justify-between pr-2 pl-5">
              <Brand onDark />
              <button
                type="button"
                autoFocus
                onClick={() => drawer.current?.close()}
                className="flex size-12 items-center justify-center rounded-pill text-surface/80 transition-colors hover:bg-surface/10"
              >
                <X aria-hidden="true" className="size-5" />
                <span className="sr-only">Close menu</span>
              </button>
            </div>
            <AdminMenu user={user} />
          </div>
        </dialog>
      </div>
    </AdminUserContext>
  );
}

/**
 * Frosted bar over the content: where you are on wide screens, the brand and "Menu" on narrow
 * ones. It stays on top while the page scrolls, so the content shows softly through it.
 */
function TopBar({ onOpenMenu }: { onOpenMenu: () => void }) {
  const pathname = usePathname();
  const section = pathname.split("/")[1] ?? "";
  const where = isAdminSection(section)
    ? ADMIN_SECTIONS[section].title
    : "Dashboard";

  return (
    <header className="sticky top-0 z-30 px-3 pt-3 sm:px-6">
      <div className="mx-auto flex min-h-14 max-w-shell items-center justify-between gap-3 rounded-pill bg-surface/75 pr-1.5 pl-5 backdrop-blur-xl backdrop-saturate-150">
        <div className="lg:hidden">
          <Brand />
        </div>
        <p className="hidden text-body text-ink-muted lg:block">
          Admin <span aria-hidden="true">/</span>{" "}
          <span className="font-semibold text-ink">{where}</span>
        </p>
        <button
          type="button"
          onClick={onOpenMenu}
          className="flex min-h-touch items-center gap-2 rounded-pill bg-accent px-4 text-body font-semibold text-surface transition-colors hover:bg-accent-hover lg:hidden"
        >
          <Menu aria-hidden="true" className="size-5" />
          Menu
        </button>
      </div>
    </header>
  );
}

/** The mark and name. `onDark` for the deep-teal menu, where the name is white. */
function Brand({ onDark = false }: { onDark?: boolean }) {
  return (
    <div className="flex items-center gap-2.5">
      <BrandMark size={28} />
      <p
        className={`text-heading font-semibold ${onDark ? "text-surface" : "text-ink"}`}
      >
        ReaderOps
      </p>
    </div>
  );
}

/** The signed-in admin's initials, for the avatar circle. */
function initials(name: string): string {
  const parts = name.trim().split(/\s+/);
  return ((parts[0]?.[0] ?? "") + (parts[1]?.[0] ?? "")).toUpperCase() || "A";
}

/**
 * Who is signed in, the grouped section links, then Settings and Sign out at the bottom. White
 * on the deep-teal panel; the current page is a white pill, so it reads at a glance.
 */
function AdminMenu({ user }: { user: Me }) {
  const router = useRouter();

  async function signOutAndLeave() {
    await signOut();
    router.replace(ADMIN_SIGN_IN_PATH);
  }

  return (
    <div className="flex min-h-0 flex-1 flex-col">
      <div className="mx-3 flex items-center gap-3 rounded-card bg-surface/10 px-3 py-2.5">
        <span
          aria-hidden="true"
          className="flex size-10 shrink-0 items-center justify-center rounded-pill bg-surface text-label font-semibold text-accent-deep"
        >
          {initials(user.full_name)}
        </span>
        <span className="flex min-w-0 flex-col">
          <span className="truncate text-body font-semibold">
            {user.full_name}
          </span>
          <span className="text-label text-surface/75">Programme admin</span>
        </span>
      </div>

      <nav aria-label="Admin" className="flex-1 overflow-y-auto px-3 py-5">
        <ul className="flex flex-col gap-0.5">
          <MenuLink href="/" icon={LayoutDashboard} label="Dashboard" />
        </ul>
        {ADMIN_MENU_GROUPS.map((group) => (
          <div key={group.title} className="mt-6 flex flex-col gap-1.5">
            <p className="px-3 text-label text-surface/65">{group.title}</p>
            <ul className="flex flex-col gap-0.5">
              {group.sections.map((section) => (
                <MenuLink
                  key={section}
                  href={`/${section}`}
                  icon={ADMIN_SECTIONS[section].icon}
                  label={ADMIN_SECTIONS[section].title}
                />
              ))}
            </ul>
          </div>
        ))}
      </nav>

      <ul className="flex flex-col gap-0.5 border-t border-surface/10 p-3">
        <MenuLink
          href="/settings"
          icon={ADMIN_SECTIONS.settings.icon}
          label={ADMIN_SECTIONS.settings.title}
        />
        <li>
          <button
            type="button"
            onClick={signOutAndLeave}
            className="flex min-h-touch w-full items-center gap-3 rounded-pill px-3 text-body text-surface/80 transition-colors hover:bg-surface/10 hover:text-surface"
          >
            <LogOut aria-hidden="true" className="size-5 shrink-0" />
            Sign out
          </button>
        </li>
      </ul>
    </div>
  );
}

function MenuLink({
  href,
  icon: Icon,
  label,
}: {
  href: string;
  icon: LucideIcon;
  label: string;
}) {
  const pathname = usePathname();
  const current = href === "/" ? pathname === href : pathname.startsWith(href);

  return (
    <li>
      <Link
        href={href}
        aria-current={current ? "page" : undefined}
        className={`flex min-h-touch items-center gap-3 rounded-pill px-3 text-body transition-colors duration-200 ${
          current
            ? "bg-surface font-semibold text-accent-deep"
            : "text-surface/85 hover:bg-surface/10 hover:text-surface"
        }`}
      >
        <Icon aria-hidden="true" className="size-5 shrink-0" />
        {label}
      </Link>
    </li>
  );
}
