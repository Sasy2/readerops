import { formatDate } from "@readerops/core/formatDate";
import { formatGhanaPhone, normalizeGhanaPhone } from "@readerops/core/phone";
import { CheckIcon, InfoIcon, PeopleIcon } from "@readerops/ui/icons";
import {
  ageOn,
  initials,
  languageLabel,
  sexLabel,
  type Customer,
} from "@/lib/customer";

/**
 * Who the distributor is serving. Age, sex and language are always shown: screening needs them
 * (S-21, S-77). Name and consent only reach the distributor who registered them (X-01, D-40).
 */
export function CustomerCard({
  customer,
  phone,
  today,
}: {
  customer: Customer;
  /** As the distributor typed it; the server never returns it (X-14). Null when not known. */
  phone: string | null;
  /** YYYY-MM-DD, to work out the age. */
  today: string;
}) {
  const normalized = phone && normalizeGhanaPhone(phone);
  const name = customer.registered_by_me ? customer.name : null;
  const title = name
    ? name
    : customer.registered_by_me
      ? "Name removed"
      : "Returning customer";

  return (
    <section
      aria-labelledby="customer-name"
      className="overflow-hidden rounded-sheet border border-border bg-surface shadow-card"
    >
      <div className="flex items-center gap-4 px-gutter pt-5 pb-4">
        <div
          aria-hidden="true"
          className={`flex size-14 shrink-0 items-center justify-center rounded-pill text-heading font-semibold ${
            name ? "bg-accent text-surface" : "bg-surface-subtle text-ink-muted"
          }`}
        >
          {name ? initials(name) : <PeopleIcon className="size-7" />}
        </div>
        <div className="flex min-w-0 flex-col">
          <h2
            id="customer-name"
            className="text-title font-semibold break-words"
          >
            {title}
          </h2>
          {phone && (
            <p className="text-ink-muted tabular-nums">
              {normalized ? formatGhanaPhone(normalized) : phone}
            </p>
          )}
        </div>
      </div>

      <dl className="grid grid-cols-3 divide-x divide-border border-y border-border">
        <Fact
          label="Age"
          value={String(ageOn(customer.date_of_birth, today))}
        />
        <Fact label="Sex" value={sexLabel(customer.sex)} />
        <Fact label="Language" value={languageLabel(customer.language)} />
      </dl>

      {customer.registered_by_me ? (
        <p className="flex items-center gap-2 px-gutter py-3 text-label text-ink-muted">
          <CheckIcon className="size-5 shrink-0 text-success" />
          {name
            ? `Agreed to be recorded on ${formatDate(customer.consented_at)}`
            : "Their personal data was deleted on request."}
        </p>
      ) : (
        <p className="flex items-start gap-2 bg-info-tint px-gutter py-3 text-label text-info">
          <InfoIcon className="mt-0.5 size-5 shrink-0" />
          Registered by another distributor. You can screen them, but their name
          and past visits stay with that distributor.
        </p>
      )}
    </section>
  );
}

function Fact({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex flex-col items-center gap-0.5 px-2 py-3 text-center">
      <dt className="text-caption text-ink-muted">{label}</dt>
      <dd className="text-heading font-semibold tabular-nums">{value}</dd>
    </div>
  );
}
