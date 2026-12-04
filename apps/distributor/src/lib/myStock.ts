/**
 * The stock a distributor holds (#108, D-22, D-25), as GET /api/distributor/stock returns it
 * (docs/api.md > GET /api/distributor/stock), and what the screens need to know from it.
 */

/** MyStockResource: one lens power. */
export type HeldStock = {
  /** Dioptres, e.g. 2.25. */
  lens_power: number;
  /** Pairs held. */
  quantity: number;
  /** A-24: Eyecon's alert level for this power; null when none is set. */
  low_stock_threshold: number | null;
  /** D-25: fewer pairs than the threshold. Decided by the server, never recomputed here. */
  low_stock: boolean;
};

/** Pairs held across every power. */
export function totalPairs(stock: HeldStock[]): number {
  return stock.reduce((sum, line) => sum + line.quantity, 0);
}

/** The powers running low, fewest pairs first, so the most urgent one is named. */
export function lowStock(stock: HeldStock[]): HeldStock[] {
  return stock
    .filter((line) => line.low_stock)
    .sort((a, b) => a.quantity - b.quantity);
}
