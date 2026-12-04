/**
 * An allocation (A-19 to A-21, A-41, A-61, D-23): stock sent from Eyecon's store to a
 * distributor, `pending` until they confirm what arrived. Both apps receive it as the server's
 * AllocationResource (docs/api.md > Allocations).
 */
export type Allocation = {
  id: number;
  distributor: { id: string; full_name: string };
  status: "pending" | "confirmed";
  /** One per lens power, lowest power first. */
  lines: {
    /** Dioptres, e.g. 2.25. */
    lens_power: number;
    /** Pairs sent. */
    quantity: number;
    /** D-23: what the distributor confirmed; null while pending. */
    received_quantity: number | null;
  }[];
  total_quantity: number;
  /** A-61: YYYY-MM-DD. */
  repayment_due_on: string;
  note: string | null;
  /** A-41: confirmed with fewer pairs than were sent on any line. */
  mismatch: boolean;
  confirmed_at: string | null;
  created_at: string;
};
