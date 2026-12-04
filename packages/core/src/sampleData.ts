/**
 * Sample numbers for the two home screens until their API endpoints exist (AGENTS.md: build UI
 * against mock data, switch to the real endpoint once it is merged). Every screen that shows
 * these says so, so nobody mistakes them for real figures.
 */

/**
 * What a distributor needs to act on, and how their month is going. Deliveries to confirm and
 * low stock are real (#108: StockAttention in the distributor app).
 */
export type DistributorSummary = {
  // TODO(#108): from GET /api/stock/mine
  allocationsToConfirm: number;
  lowStock: { lensPower: string; left: number }[];
  // TODO(#42): from the distributor's referrals endpoint; #111 shows the same sample list
  // TODO(#111): from GET /api/referrals/mine
  referralsToFollowUp: number;
  // TODO(#107): from the offline queue (D-38)
  waitingToSync: number;
  // TODO(#58): this month's activity (#121); TODO(#119): pending vs verified earnings
  // TODO(#58): this month's activity (#121); TODO(#47, #58): verified vs waiting earnings (#119)
  month: {
    screenings: number;
    sales: number;
    /** Customers who needed a power the distributor had none of (#121). */
    walkAways: number;
    earnedCedis: number;
    verifiedCedis: number;
  };
  // TODO(#58): last month's activity, to compare with (#121)
  lastMonth: { screenings: number; sales: number; walkAways: number };
};

/** What needs an admin's attention across the programme, and this week's totals. */
export type AdminSummary = {
  // TODO(#115): quality flags not yet reviewed
  flagsToReview: number;
  // TODO(#95): lens powers below their store threshold
  lowStockPowers: number;
  // TODO(#96): allocations sent but not confirmed by the distributor
  allocationsUnconfirmed: number;
  // TODO(#98): distributors with overdue credit
  overdueCredit: { distributors: number; cedis: number };
  // TODO(#101): referrals not yet closed
  openReferrals: number;
  // TODO(#102): commissions to pay this cycle
  payoutsDue: { distributors: number; cedis: number };
  // TODO(#113): usage this week
  week: {
    screenings: number;
    sales: number;
    activeDistributors: number;
    referralRatePercent: number;
  };
};

export function sampleDistributorSummary(): DistributorSummary {
  return {
    referralsToFollowUp: 3,
    waitingToSync: 4,
    month: {
      screenings: 18,
      sales: 7,
      walkAways: 2,
      earnedCedis: 84,
      verifiedCedis: 60,
    },
    lastMonth: { screenings: 14, sales: 6, walkAways: 3 },
  };
}

export function sampleAdminSummary(): AdminSummary {
  return {
    flagsToReview: 5,
    lowStockPowers: 3,
    allocationsUnconfirmed: 4,
    overdueCredit: { distributors: 2, cedis: 450 },
    openReferrals: 11,
    payoutsDue: { distributors: 9, cedis: 1240 },
    week: {
      screenings: 142,
      sales: 61,
      activeDistributors: 18,
      referralRatePercent: 23,
    },
  };
}

/** Ghana cedis, e.g. 1240 → "GH₵ 1,240". */
export function formatCedis(amount: number): string {
  return `GH₵ ${amount.toLocaleString("en-GH")}`;
}
