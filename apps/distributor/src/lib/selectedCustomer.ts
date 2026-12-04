import type { Customer } from "./customer";

/**
 * The customer being screened, kept for this browser tab so `/test?customer={id}` reopens them
 * after a reload. That matters most for a customer another distributor registered (D-40):
 * GET /api/distributor/customers/{id} refuses those (X-01), so this copy is the only way back.
 * sessionStorage belongs to this tab only and is gone when it closes. It is the server's
 * customer object, which never holds the phone number (X-14).
 */
const KEY = "readerops.screening-customer";

export function rememberCustomer(customer: Customer) {
  window.sessionStorage.setItem(KEY, JSON.stringify(customer));
}

/** The remembered customer when it is the one with this id, otherwise null. */
export function rememberedCustomer(id: number): Customer | null {
  try {
    const customer = JSON.parse(
      window.sessionStorage.getItem(KEY) ?? "null",
    ) as Customer | null;
    return customer?.id === id ? customer : null;
  } catch {
    return null;
  }
}

/** `/test?customer=42`: the screening for this customer. */
export function screeningPath(customerId: number): string {
  return `/test?customer=${customerId}`;
}

/** The customer id in `/test?customer=42`, or null when missing or not a whole number. */
export function customerIdFrom(value: string | null): number | null {
  if (!value || !/^\d+$/.test(value)) return null;
  return Number(value);
}
