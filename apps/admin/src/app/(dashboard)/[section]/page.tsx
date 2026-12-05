import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { ButtonLink } from "@readerops/ui/ButtonLink";
import { EmptyState } from "@readerops/ui/StateMessage";
import {
  ADMIN_SECTIONS,
  isAdminSection,
} from "@/components/admin/adminSections";
import { PageHeader } from "@/components/admin/Page";

type Props = { params: Promise<{ section: string }> };

/** Sections that have their own page now, instead of this placeholder. */
const BUILT: string[] = [
  "settings", // #103
  "stock", // #95
  "regions", // #94
  "distributors", // #92
  "protocol", // #99
  "credit", // #98
  "referrals", // #101
  "payouts", // #102
];

/** Prerender one placeholder per unbuilt admin section; any other URL is a 404. */
export function generateStaticParams() {
  return Object.keys(ADMIN_SECTIONS)
    .filter((section) => !BUILT.includes(section))
    .map((section) => ({ section }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { section } = await params;
  return isAdminSection(section)
    ? { title: `${ADMIN_SECTIONS[section].title} · ReaderOps` }
    : {};
}

/**
 * /admin/<section>: placeholder until each section's own ticket builds it, so the dashboard's
 * links lead somewhere real instead of a 404.
 */
export default async function AdminSectionPage({ params }: Props) {
  const { section } = await params;
  if (!isAdminSection(section)) notFound();
  const { title, ticket } = ADMIN_SECTIONS[section];

  return (
    <>
      <PageHeader section={section} title={title} />
      <div className="rounded-sheet glass py-6">
        <EmptyState
          title="Coming soon"
          message={`This page is being built (#${ticket}).`}
          action={
            <ButtonLink href="/" variant="tinted">
              Back to dashboard
            </ButtonLink>
          }
        />
      </div>
    </>
  );
}
