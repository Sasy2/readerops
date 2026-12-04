import {
  Banknote,
  ChartColumn,
  ClipboardCheck,
  CreditCard,
  Map as MapIcon,
  Package,
  Send,
  Settings,
  Users,
  type LucideIcon,
} from "lucide-react";

/**
 * The admin sections, by URL segment, with the ticket that builds each page. The dashboard
 * links into them and the admin menu (#87) lists them, grouped so ten items stay easy to scan.
 */
export const ADMIN_SECTIONS = {
  distributors: { title: "Distributors", ticket: 92, icon: Users },
  regions: { title: "Regions", ticket: 94, icon: MapIcon },
  stock: { title: "Stock", ticket: 95, icon: Package },
  credit: { title: "Credit", ticket: 98, icon: CreditCard },
  payouts: { title: "Payouts", ticket: 102, icon: Banknote },
  protocol: { title: "Protocol", ticket: 99, icon: ClipboardCheck },
  referrals: { title: "Referrals", ticket: 101, icon: Send },
  analytics: { title: "Analytics", ticket: 113, icon: ChartColumn },
  settings: { title: "Settings", ticket: 103, icon: Settings },
} satisfies Record<string, { title: string; ticket: number; icon: LucideIcon }>;

export type AdminSection = keyof typeof ADMIN_SECTIONS;

/** Menu groups, in order. Settings sits apart at the bottom of the menu. */
export const ADMIN_MENU_GROUPS: { title: string; sections: AdminSection[] }[] =
  [
    { title: "People", sections: ["distributors", "regions"] },
    { title: "Stock and money", sections: ["stock", "credit", "payouts"] },
    { title: "Programme", sections: ["protocol", "referrals", "analytics"] },
  ];

export function isAdminSection(value: string): value is AdminSection {
  return Object.hasOwn(ADMIN_SECTIONS, value);
}
