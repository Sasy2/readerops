/**
 * D-24: a distributor's request for more pairs of one lens power, as both apps receive it
 * (StockRequestResource: GET /api/admin/stock-requests, /api/distributor/stock-requests).
 */
export type StockRequest = {
  id: number;
  distributor: { id: string; full_name: string };
  /** Dioptres, e.g. 2.25. */
  lens_power: number;
  /** Pairs asked for. */
  quantity: number;
  note: string | null;
  created_at: string;
};
