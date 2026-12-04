import type { Metadata } from "next";
import { Customers } from "./Customers";

export const metadata: Metadata = { title: "Customers · ReaderOps" };

/**
 * /customers (#105, D-06 to D-09, D-40): find a customer by phone, register a new one with their
 * consent, and see a returning customer's past visits.
 */
export default function CustomersPage() {
  return (
    <>
      <h1 className="text-title font-semibold">Customers</h1>
      <Customers />
    </>
  );
}
