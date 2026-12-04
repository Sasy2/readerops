/**
 * The distributor's pages that are not built yet, by URL segment, with the ticket that builds
 * each one (#90) and the page they are opened from. Until their ticket lands each one shows a
 * "Coming soon" placeholder instead of a 404, like the admin sections.
 */
export const DISTRIBUTOR_SECTIONS = {
  earnings: {
    title: "Earnings",
    ticket: 119,
    back: { href: "/profile", label: "Back to profile" },
  },
} satisfies Record<
  string,
  { title: string; ticket: number; back: { href: string; label: string } }
>;

export type DistributorSection = keyof typeof DISTRIBUTOR_SECTIONS;

export function isDistributorSection(
  value: string,
): value is DistributorSection {
  return Object.hasOwn(DISTRIBUTOR_SECTIONS, value);
}
