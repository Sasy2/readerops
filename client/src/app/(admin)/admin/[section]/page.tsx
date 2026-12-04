import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { ButtonLink } from "@/components/ui/ButtonLink";
import { EmptyState } from "@/components/ui/StateMessage";
import {
  ADMIN_SECTIONS,
  isAdminSection,
} from "@/components/admin/adminSections";

type Props = { params: Promise<{ section: string }> };

/** Prerender one placeholder per admin section; any other URL is a 404. */
export function generateStaticParams() {
  return Object.keys(ADMIN_SECTIONS).map((section) => ({ section }));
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
      <h1 className="text-title font-semibold">{title}</h1>
      <EmptyState
        title="Coming soon"
        message={`This page is being built (#${ticket}).`}
        action={
          <ButtonLink href="/admin" variant="tinted">
            Back to dashboard
          </ButtonLink>
        }
      />
    </>
  );
}
