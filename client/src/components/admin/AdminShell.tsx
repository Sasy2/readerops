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
import { useEffect, useRef, type MouseEvent, type ReactNode } from "react";
import { BrandMark } from "@/components/BrandMark";
import { Button } from "@/components/ui/Button";
import { signOut, type Me } from "@/lib/auth";
import { ADMIN_MENU_GROUPS, ADMIN_SECTIONS } from "./adminSections";

export const ADMIN_SIGN_IN_PATH = "/admin/sign-in";

/**
 * The frame every admin page lives in (#87, X-19: 360 to 1920px).
 *
 * From 1024px a sidebar is always visible: hidden navigation is found about half as often,
 * and worst on desktop (NN/g). Below that, a top bar has a labelled "Menu" button that opens
 * the same menu in a native <dialog>: showModal() keeps focus inside, makes the page behind
 * inert, closes on Escape or the Android back gesture, and returns focus to the button.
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
    <div className="flex flex-1">
      <aside className="sticky top-0 hidden h-dvh w-64 shrink-0 flex-col border-r border-border bg-surface lg:flex">
        <div className="flex min-h-14 items-center border-b border-border px-gutter">
          <Brand />
        </div>
        <AdminMenu user={user} />
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex min-h-14 items-center justify-between gap-3 border-b border-border bg-surface px-gutter lg:hidden">
          <Brand />
          <button
            type="button"
            onClick={() => drawer.current?.showModal()}
            className="flex min-h-touch items-center gap-2 rounded-pill px-4 text-body font-semibold text-accent hover:bg-accent-tint"
          >
            <Menu aria-hidden="true" className="size-5" />
            Menu
          </button>
        </header>

        <main
          id="main"
          className="mx-auto flex w-full max-w-shell flex-1 flex-col gap-section px-gutter py-section"
        >
          {children}
        </main>
      </div>

      <dialog
        ref={drawer}
        aria-label="Admin menu"
        onClick={closeOnBackdrop}
        className="m-0 h-dvh max-h-none w-80 max-w-[85vw] border-r border-border bg-surface p-0 text-ink backdrop:bg-ink/30 lg:hidden"
      >
        <div className="flex h-full flex-col">
          <div className="flex min-h-14 items-center justify-between border-b border-border pr-1 pl-gutter">
            {/* The top bar already says "Admin"; the narrow drawer only needs the name. */}
            <Brand showArea={false} />
            <button
              type="button"
              autoFocus
              onClick={() => drawer.current?.close()}
              className="flex size-12 items-center justify-center rounded-pill text-ink-muted hover:bg-surface-hover"
            >
              <X aria-hidden="true" className="size-5" />
              <span className="sr-only">Close menu</span>
            </button>
          </div>
          <AdminMenu user={user} />
        </div>
      </dialog>
    </div>
  );
}

function Brand({ showArea = true }: { showArea?: boolean }) {
  return (
    <div className="flex items-center gap-2.5">
      <BrandMark size={28} />
      <p className="text-heading font-semibold">ReaderOps</p>
      {showArea && (
        <p className="border-l border-border pl-2.5 text-heading text-ink-muted">
          Admin
        </p>
      )}
    </div>
  );
}

/** The grouped section links, then the signed-in admin and Sign out at the bottom. */
function AdminMenu({ user }: { user: Me }) {
  const router = useRouter();

  async function signOutAndLeave() {
    await signOut();
    router.replace(ADMIN_SIGN_IN_PATH);
  }

  return (
    <div className="flex min-h-0 flex-1 flex-col">
      <nav aria-label="Admin" className="flex-1 overflow-y-auto px-3 py-4">
        <ul className="flex flex-col gap-1">
          <MenuLink href="/admin" icon={LayoutDashboard} label="Dashboard" />
        </ul>
        {ADMIN_MENU_GROUPS.map((group) => (
          <div key={group.title} className="mt-5 flex flex-col gap-1">
            <p className="px-3 text-caption font-semibold text-ink-subtle">
              {group.title}
            </p>
            <ul className="flex flex-col gap-1">
              {group.sections.map((section) => (
                <MenuLink
                  key={section}
                  href={`/admin/${section}`}
                  icon={ADMIN_SECTIONS[section].icon}
                  label={ADMIN_SECTIONS[section].title}
                />
              ))}
            </ul>
          </div>
        ))}
        <ul className="mt-5 flex flex-col gap-1 border-t border-border pt-4">
          <MenuLink
            href="/admin/settings"
            icon={ADMIN_SECTIONS.settings.icon}
            label={ADMIN_SECTIONS.settings.title}
          />
        </ul>
      </nav>

      <div className="flex flex-col gap-3 border-t border-border p-4">
        <div className="flex flex-col">
          <p className="truncate text-body font-semibold">{user.full_name}</p>
          <p className="text-label text-ink-muted">Admin</p>
        </div>
        <Button
          variant="tinted"
          icon={<LogOut className="size-5" />}
          onClick={signOutAndLeave}
        >
          Sign out
        </Button>
      </div>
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
  const current =
    href === "/admin" ? pathname === href : pathname.startsWith(href);

  return (
    <li>
      <Link
        href={href}
        aria-current={current ? "page" : undefined}
        className={`flex min-h-touch items-center gap-3 rounded-control px-3 text-body transition-colors ${
          current
            ? "bg-accent-tint font-semibold text-accent"
            : "text-ink hover:bg-surface-hover"
        }`}
      >
        <Icon aria-hidden="true" className="size-5 shrink-0" />
        {label}
      </Link>
    </li>
  );
}
