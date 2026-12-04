/**
 * What the signed-in distributor owes Eyecon for stock (#110, D-41 to D-43).
 *
 * Sample data until the server's #41 adds the distributor's own credit endpoint. It follows the
 * documented shape of GET /api/admin/distributors/{id}/credit (docs/api.md > Stock credit),
 * which #41 is expected to return for "me"; the page says the numbers are samples.
 */
import type { CreditStatement } from "@readerops/core/credit";

// TODO(#41): replace with useApiData<{ data: CreditStatement }> on the endpoint #41 adds.
export function sampleMyCredit(): CreditStatement {
  return {
    balance_pesewas: 17500,
    next_due_on: "2027-01-10",
    overdue: false,
    entries: [
      {
        id: 3,
        type: "repayment",
        amount_pesewas: -5000,
        quantity: null,
        unit_cost_pesewas: null,
        allocation_id: null,
        due_on: null,
        paid_on: "2026-12-03",
        note: "Receipt 12",
        created_at: "2026-12-03T15:00:00.000000Z",
      },
      {
        id: 2,
        type: "charge",
        amount_pesewas: 22500,
        quantity: 30,
        unit_cost_pesewas: 750,
        allocation_id: 3,
        due_on: "2027-01-10",
        paid_on: null,
        note: null,
        created_at: "2026-12-01T09:00:00.000000Z",
      },
    ],
  };
}
