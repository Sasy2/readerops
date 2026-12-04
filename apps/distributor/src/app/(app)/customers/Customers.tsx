"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { todayIso } from "@readerops/core/formatDate";
import { Button } from "@readerops/ui/Button";
import { useToast } from "@readerops/ui/Toast";
import type { Customer } from "@/lib/customer";
import { CustomerCard } from "@/components/customers/CustomerCard";
import { CustomerHistory } from "./CustomerHistory";
import { CustomerSearch } from "@/components/customers/CustomerSearch";
import { RegisterCustomer } from "@/components/customers/RegisterCustomer";
import { rememberCustomer, screeningPath } from "@/lib/selectedCustomer";

/**
 * What the page shows. `today` is read on a tap, never during render: Next.js prerenders this
 * page, so no clock reads there. X-14: a searched phone lives only here, in memory: never in
 * the URL, storage or a log, so it is gone when the page closes. It is null for a customer
 * picked from the list, whose number the server never sends.
 */
type View =
  | { kind: "list" }
  | { kind: "register"; phone: string; today: string }
  | {
      kind: "customer";
      customer: Customer;
      phone: string | null;
      today: string;
    };

/** All my customers with a search, registration with consent, and each customer's visits. */
export function Customers() {
  const showToast = useToast();
  const router = useRouter();
  const [view, setView] = useState<View>({ kind: "list" });

  function show(customer: Customer, phone: string | null) {
    setView({ kind: "customer", customer, phone, today: todayIso() });
  }

  if (view.kind === "register") {
    return (
      <RegisterCustomer
        phone={view.phone}
        today={view.today}
        onCancel={() => setView({ kind: "list" })}
        onSaved={(customer, phone) => {
          showToast("Customer saved");
          show(customer, phone);
        }}
        onAlreadyRegistered={(customer, phone) => show(customer, phone)}
      />
    );
  }

  if (view.kind === "customer") {
    return (
      <>
        <CustomerCard
          customer={view.customer}
          phone={view.phone}
          today={view.today}
        />
        <Button
          onClick={() => {
            rememberCustomer(view.customer);
            router.push(screeningPath(view.customer.id));
          }}
        >
          Start screening
        </Button>
        {view.customer.registered_by_me && (
          <CustomerHistory customerId={view.customer.id} />
        )}
        <Button variant="tinted" onClick={() => setView({ kind: "list" })}>
          Back to customers
        </Button>
      </>
    );
  }

  return (
    <CustomerSearch
      onSelect={show}
      onRegister={(phone) =>
        setView({ kind: "register", phone, today: todayIso() })
      }
    />
  );
}
