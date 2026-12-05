import {
  Banknote,
  ChartColumn,
  ClipboardCheck,
  CreditCard,
  Map as MapIcon,
  Package,
  Send,
  Settings,
  ShieldAlert,
  Users,
  type LucideIcon,
} from "lucide-react";

/**
 * The admin sections, by URL segment. Each has its own page under `app/(dashboard)/<section>`;
 * the dashboard links into them and the admin menu (#87) lists them, grouped so ten items stay
 * easy to scan.
 */
export const ADMIN_SECTIONS = {
  distributors: { title: "Distributors", icon: Users },
  regions: { title: "Regions", icon: MapIcon },
  stock: { title: "Stock", icon: Package },
  credit: { title: "Credit", icon: CreditCard },
  payouts: { title: "Payouts", icon: Banknote },
  protocol: { title: "Protocol", icon: ClipboardCheck },
  referrals: { title: "Referrals", icon: Send },
  analytics: { title: "Analytics", icon: ChartColumn },
  "quality-flags": { title: "Quality flags", icon: ShieldAlert },
  settings: { title: "Settings", icon: Settings },
} satisfies Record<string, { title: string; icon: LucideIcon }>;

export type AdminSection = keyof typeof ADMIN_SECTIONS;

/** Menu groups, in order. Settings sits apart at the bottom of the menu. */
export const ADMIN_MENU_GROUPS: { title: string; sections: AdminSection[] }[] =
  [
    { title: "People", sections: ["distributors", "regions"] },
    { title: "Stock and money", sections: ["stock", "credit", "payouts"] },
    {
      title: "Programme",
      sections: ["protocol", "referrals", "analytics", "quality-flags"],
    },
  ];

export function isAdminSection(value: string): value is AdminSection {
  return Object.hasOwn(ADMIN_SECTIONS, value);
}
