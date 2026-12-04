import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import type { ComponentType, SVGProps } from "react";
import {
  BoxIcon,
  ChevronRightIcon,
  PeopleIcon,
  SyncIcon,
  WalletIcon,
} from "@readerops/ui/icons";
import { HomeGreeting } from "@/components/home/HomeGreeting";
import { StockSummary } from "@/components/home/StockSummary";

export const metadata: Metadata = { title: "Home · ReaderOps" };

/** The references' quick actions: a coloured tile with a large icon, the name under it. */
const QUICK_ACTIONS: {
  href: string;
  label: string;
  icon: ComponentType<SVGProps<SVGSVGElement>>;
  tile: string;
}[] = [
  {
    href: "/customers",
    label: "Customers",
    icon: PeopleIcon,
    tile: "bg-aqua-tint text-accent-deep",
  },
  {
    href: "/stock",
    label: "My stock",
    icon: BoxIcon,
    tile: "bg-apricot-tint text-[#a4521c]",
  },
  {
    href: "/stock#ask-heading",
    label: "Ask for stock",
    icon: SyncIcon,
    tile: "bg-accent-tint text-accent",
  },
  {
    href: "/credit",
    label: "What I owe",
    icon: WalletIcon,
    tile: "bg-lavender-tint text-[#4652b0]",
  },
];

/**
 * /app: the distributor's home, after the phone references: a two-tone greeting, the screening
 * as a picture card (their core job), a summary of their stock from the server, and quick
 * actions. Referrals (#42), records waiting (#107) and the month's activity and earnings
 * (#47, #58) join once their data exists.
 */
export default function DistributorHomePage() {
  return (
    <>
      <HomeGreeting />

      <Link
        href="/test"
        className="relative isolate flex min-h-60 flex-col justify-end overflow-hidden rounded-sheet p-5 text-surface"
      >
        {/* A placeholder illustration until real photos are chosen. */}
        <Image
          src="/images/screening-hero.svg"
          alt=""
          fill
          unoptimized
          priority
          className="-z-20 object-cover"
        />
        <span
          aria-hidden="true"
          className="absolute inset-0 -z-10 bg-linear-to-t from-accent-deep/90 via-accent-deep/30 to-transparent"
        />
        <span className="text-label text-surface/85">
          Near vision screening
        </span>
        <span className="flex items-end justify-between gap-4">
          <span className="text-[1.625rem] leading-tight font-semibold">
            Start a screening
          </span>
          <span
            aria-hidden="true"
            className="flex size-12 shrink-0 items-center justify-center rounded-pill bg-apricot text-ink"
          >
            <ChevronRightIcon className="size-6" />
          </span>
        </span>
      </Link>

      <StockSummary />

      <section
        aria-labelledby="actions-heading"
        className="flex flex-col gap-3"
      >
        <h2 id="actions-heading" className="text-title font-semibold">
          Quick actions
        </h2>
        <ul className="grid grid-cols-4 gap-2.5">
          {QUICK_ACTIONS.map(({ href, label, icon: Icon, tile }) => (
            <li key={href}>
              <Link
                href={href}
                className="flex h-full flex-col items-center gap-2 rounded-[1.5rem] bg-surface px-1.5 pt-2 pb-3 text-center text-caption font-semibold"
              >
                <span
                  aria-hidden="true"
                  className={`flex aspect-square w-full items-center justify-center rounded-[1.125rem] ${tile}`}
                >
                  <Icon className="size-8" />
                </span>
                {label}
              </Link>
            </li>
          ))}
        </ul>
      </section>
    </>
  );
}
