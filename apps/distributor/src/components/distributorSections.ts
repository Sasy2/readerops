/**
 * The distributor's pages that are not built yet, by URL segment, with the ticket that builds
 * each one (#90). The bottom navigation links to them, and until their ticket lands each one
 * shows a "Coming soon" placeholder instead of a 404, like the admin sections.
 */
export const DISTRIBUTOR_SECTIONS = {
  customers: { title: "Customers", ticket: 105 },
  stock: { title: "Stock", ticket: 108 },
  earnings: { title: "Earnings", ticket: 119 },
} satisfies Record<string, { title: string; ticket: number }>;

export type DistributorSection = keyof typeof DISTRIBUTOR_SECTIONS;

export function isDistributorSection(
  value: string,
): value is DistributorSection {
  return Object.hasOwn(DISTRIBUTOR_SECTIONS, value);
}
