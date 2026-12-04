"use client";

import { useEffect, useState } from "react";
import { ApiError, type ApiPage } from "@readerops/core/api";
import { formatDate, todayIso } from "@readerops/core/formatDate";
import { formatGhanaPhone } from "@readerops/core/phone";
import { ApiDataError, useApiData } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { Card } from "@readerops/ui/Card";
import { Input } from "@readerops/ui/Input";
import { Pager } from "@readerops/ui/Pager";
import { EmptyState, LoadingState } from "@readerops/ui/StateMessage";
import { ChevronRightIcon, PeopleIcon } from "@readerops/ui/icons";
import {
  ageOn,
  customerSearch,
  initials,
  lookupCustomer,
  sexLabel,
  type Customer,
} from "@/lib/customer";

/** Wait this long after the last key before searching, so typing a name sends one request. */
const SEARCH_DELAY_MS = 350;

type CannotSearch = () => void;

/**
 * D-06: the distributor's own customers, with one search box above them. A name filters the
 * list; a whole phone number is looked up, which also finds customers other distributors
 * registered (D-40). When nobody has the number, registration is offered with it filled in.
 */
export function CustomerSearch({
  onSelect,
  onRegister,
  onCannotSearch,
}: {
  /** `phone` is the number searched for, or null when picked from the list (it is never sent). */
  onSelect: (customer: Customer, phone: string | null) => void;
  /** Opens registration, with the searched number filled in when there is one. */
  onRegister: (phone: string) => void;
  /**
   * Called on a lost connection instead of the offline screen, so the screening can carry on
   * without the server (D-36).
   */
  onCannotSearch?: CannotSearch;
}) {
  const [query, setQuery] = useState("");
  const [page, setPage] = useState(1);
  const search = customerSearch(useDebounced(query, SEARCH_DELAY_MS));

  return (
    <section aria-label="Customers" className="flex flex-col gap-4">
      <Card className="flex flex-col gap-4">
        <Input
          label="Find a customer"
          hint="Type a name, or the whole phone number"
          type="search"
          autoComplete="off"
          enterKeyHint="search"
          value={query}
          onChange={(event) => {
            setQuery(event.target.value);
            setPage(1);
          }}
        />
        {/* A whole number shows its own result, which offers registration when nobody has it. */}
        {search.kind !== "phone" && (
          <Button variant="tinted" onClick={() => onRegister("")}>
            Register new customer
          </Button>
        )}
      </Card>

      {search.kind === "phone" ? (
        <PhoneResult
          key={search.phone}
          phone={search.phone}
          onSelect={onSelect}
          onRegister={onRegister}
          onCannotSearch={onCannotSearch}
        />
      ) : search.kind === "partial_phone" ? (
        <p className="rounded-card bg-surface-subtle px-gutter py-3 text-ink-muted">
          Keep typing. A phone number is found only when it is complete, like{" "}
          <span className="whitespace-nowrap">024 123 4567</span>.
        </p>
      ) : (
        <CustomerList
          search={search.kind === "name" ? search.text : ""}
          page={page}
          onPage={setPage}
          onSelect={onSelect}
          onRegister={onRegister}
          onCannotSearch={onCannotSearch}
        />
      )}
    </section>
  );
}

/** GET /api/distributor/customers: my customers, newest first, optionally by name. */
function CustomerList({
  search,
  page,
  onPage,
  onSelect,
  onRegister,
  onCannotSearch,
}: {
  search: string;
  page: number;
  onPage: (page: number) => void;
  onSelect: (customer: Customer, phone: null) => void;
  onRegister: (phone: string) => void;
  onCannotSearch?: CannotSearch;
}) {
  const params = new URLSearchParams({ page: String(page) });
  if (search) params.set("search", search);
  const customers = useApiData<ApiPage<Customer>>(
    `/api/distributor/customers?${params}`,
  );
  useCannotSearch(customers.error, onCannotSearch);

  if (customers.error) {
    return (
      <ApiDataError
        title="Could not load your customers"
        error={customers.error}
        onRetry={customers.reload}
      />
    );
  }
  if (!customers.data) return <LoadingState title="Loading customers…" />;

  const { data, meta } = customers.data;
  if (data.length === 0) {
    return search ? (
      <EmptyState
        title={`No one called “${search}”`}
        message="Try their whole phone number. It also finds customers other distributors registered."
      />
    ) : (
      <EmptyState
        title="No customers yet"
        message="Customers you register show here."
        action={
          <Button onClick={() => onRegister("")}>Register new customer</Button>
        }
      />
    );
  }

  return (
    <div className="flex flex-col gap-3">
      <p className="text-label text-ink-muted" aria-live="polite">
        {search
          ? `${meta.total} found`
          : `${meta.total} ${meta.total === 1 ? "customer" : "customers"}`}
      </p>
      <ul
        aria-busy={customers.loading || undefined}
        className="divide-y divide-border overflow-hidden rounded-card border border-border bg-surface"
      >
        {data.map((customer) => (
          <li key={customer.id}>
            <CustomerRow
              customer={customer}
              onSelect={() => onSelect(customer, null)}
            />
          </li>
        ))}
      </ul>
      <Pager
        label="Customer pages"
        page={meta.current_page}
        lastPage={meta.last_page}
        onChange={onPage}
        previousLabel="Newer"
        nextLabel="Older"
      />
    </div>
  );
}

type Lookup =
  | { state: "loading" }
  | { state: "found"; customer: Customer }
  | { state: "not_found" }
  | { state: "failed"; error: unknown };

/** POST /api/distributor/customers/lookup for a whole number (X-14: never in a URL). */
function PhoneResult({
  phone,
  onSelect,
  onRegister,
  onCannotSearch,
}: {
  phone: string;
  onSelect: (customer: Customer, phone: string) => void;
  onRegister: (phone: string) => void;
  onCannotSearch?: CannotSearch;
}) {
  const [lookup, setLookup] = useState<Lookup>({ state: "loading" });
  const [attempt, setAttempt] = useState(0);
  useCannotSearch(
    lookup.state === "failed" ? lookup.error : undefined,
    onCannotSearch,
  );

  useEffect(() => {
    let current = true;
    lookupCustomer(phone)
      .then((customer) => current && setLookup({ state: "found", customer }))
      .catch((error: unknown) => {
        if (!current) return;
        setLookup(
          error instanceof ApiError && error.code === "not_found"
            ? { state: "not_found" }
            : { state: "failed", error },
        );
      });
    return () => {
      current = false;
    };
  }, [phone, attempt]);

  switch (lookup.state) {
    case "loading":
      return <LoadingState title="Looking up the number…" />;
    case "failed":
      return (
        <ApiDataError
          title="Could not look up the number"
          error={lookup.error}
          onRetry={() => {
            setLookup({ state: "loading" });
            setAttempt((count) => count + 1);
          }}
        />
      );
    case "found":
      return (
        <ul className="overflow-hidden rounded-card border border-border bg-surface">
          <li>
            <CustomerRow
              customer={lookup.customer}
              onSelect={() => onSelect(lookup.customer, phone)}
            />
          </li>
        </ul>
      );
    case "not_found":
      return (
        <section
          aria-live="polite"
          aria-labelledby="new-customer-heading"
          className="flex flex-col gap-4 rounded-card border-2 border-dashed border-border-strong px-gutter py-5"
        >
          <div className="flex flex-col gap-1">
            <h2
              id="new-customer-heading"
              className="text-heading font-semibold"
            >
              New customer
            </h2>
            <p className="text-ink-muted">
              No one is registered with{" "}
              <span className="font-semibold whitespace-nowrap text-ink tabular-nums">
                {formatGhanaPhone(phone)}
              </span>
              . Register them to start their record.
            </p>
          </div>
          <Button onClick={() => onRegister(phone)}>
            Register new customer
          </Button>
        </section>
      );
  }
}

/**
 * One customer in a list: who they are, and when they last came. A customer another
 * distributor registered shows no name (X-01).
 */
function CustomerRow({
  customer,
  onSelect,
}: {
  customer: Customer;
  onSelect: () => void;
}) {
  const name = customer.registered_by_me ? customer.name : null;
  // Rows only render after the list loads in the browser, never while Next.js prerenders.
  const facts = [
    `${ageOn(customer.date_of_birth, todayIso())} years`,
    sexLabel(customer.sex),
  ];
  if (!customer.registered_by_me)
    facts.push("registered by another distributor");

  return (
    <button
      type="button"
      onClick={onSelect}
      className="flex min-h-touch-lg w-full items-center gap-3 px-4 py-3 text-left hover:bg-surface-hover"
    >
      <span
        aria-hidden="true"
        className={`flex size-11 shrink-0 items-center justify-center rounded-pill font-semibold ${
          name
            ? "bg-accent-tint text-accent"
            : "bg-surface-subtle text-ink-muted"
        }`}
      >
        {name ? initials(name) : <PeopleIcon className="size-5" />}
      </span>
      <span className="flex min-w-0 flex-1 flex-col">
        <span className="truncate font-semibold">
          {name ??
            (customer.registered_by_me ? "Name removed" : "Returning customer")}
        </span>
        <span className="text-label text-ink-muted">{facts.join(", ")}</span>
        {customer.last_screened_at !== undefined && (
          <span className="text-label text-ink-muted">
            {customer.last_screened_at
              ? `Last visit ${formatDate(customer.last_screened_at)}`
              : "No visits yet"}
          </span>
        )}
      </span>
      <ChevronRightIcon className="size-5 shrink-0 text-ink-muted" />
    </button>
  );
}

/** Hands a lost connection to the parent, when it wants it. */
function useCannotSearch(error: unknown, onCannotSearch?: CannotSearch) {
  useEffect(() => {
    if (error instanceof ApiError && error.code === "network_error") {
      onCannotSearch?.();
    }
  }, [error, onCannotSearch]);
}

function useDebounced<T>(value: T, delayMs: number): T {
  const [debounced, setDebounced] = useState(value);
  useEffect(() => {
    const timer = setTimeout(() => setDebounced(value), delayMs);
    return () => clearTimeout(timer);
  }, [value, delayMs]);
  return debounced;
}
