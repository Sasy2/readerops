import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { EmptyState } from "@readerops/ui/StateMessage";
import {
  DISTRIBUTOR_SECTIONS,
  isDistributorSection,
} from "@/components/distributorSections";

type Props = { params: Promise<{ section: string }> };

/** Prerender one placeholder per distributor section; any other URL is a 404. */
export function generateStaticParams() {
  return Object.keys(DISTRIBUTOR_SECTIONS).map((section) => ({ section }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { section } = await params;
  return isDistributorSection(section)
    ? { title: `${DISTRIBUTOR_SECTIONS[section].title} · ReaderOps` }
    : {};
}

/**
 * /<section> (earnings): placeholder until each page's own ticket builds it, so the links to it
 * (#90; Earnings opens from Profile) lead somewhere real instead of a 404.
 */
export default async function DistributorSectionPage({ params }: Props) {
  const { section } = await params;
  if (!isDistributorSection(section)) notFound();
  const { title, ticket, back } = DISTRIBUTOR_SECTIONS[section];

  return (
    <>
      <h1 className="text-title font-semibold">{title}</h1>
      <EmptyState
        title="Coming soon"
        message={`This page is being built (#${ticket}).`}
        action={
          <ButtonLink href={back.href} variant="tinted">
            {back.label}
          </ButtonLink>
        }
      />
    </>
  );
}
