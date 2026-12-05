import type { Metadata } from "next";
import { BackLink } from "@/components/admin/BackLink";
import { ScreeningDetail } from "./ScreeningDetail";

export const metadata: Metadata = { title: "Screening · ReaderOps" };

// The id is only known at request time and the guard reads the URL, so this page cannot have a
// prerendered shell; it renders on request (Next 16 Cache Components, docs: route-segment-config/instant).
export const instant = false;

type Props = { params: Promise<{ id: string }> };

/**
 * /quality-flags/screenings/<id> (#115, A-36): one screening in full, opened from a flag. It
 * lives under Quality flags so the menu and the top bar show where the admin came from.
 */
export default async function ScreeningPage({ params }: Props) {
  const { id } = await params;
  return (
    <>
      <BackLink href="/quality-flags">All flags</BackLink>
      <ScreeningDetail id={id} />
    </>
  );
}
