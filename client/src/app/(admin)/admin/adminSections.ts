/**
 * The admin sections, by URL segment, with the ticket that builds each page. The dashboard
 * links into them, and the sidebar in #87 will list the same sections.
 */
export const ADMIN_SECTIONS = {
  distributors: { title: "Distributors", ticket: 92 },
  regions: { title: "Regions", ticket: 94 },
  stock: { title: "Stock", ticket: 95 },
  credit: { title: "Credit", ticket: 98 },
  protocol: { title: "Protocol", ticket: 99 },
  referrals: { title: "Referrals", ticket: 101 },
  payouts: { title: "Payouts", ticket: 102 },
  analytics: { title: "Analytics", ticket: 113 },
  settings: { title: "Settings", ticket: 103 },
} as const;

export type AdminSection = keyof typeof ADMIN_SECTIONS;

export function isAdminSection(value: string): value is AdminSection {
  return Object.hasOwn(ADMIN_SECTIONS, value);
}
