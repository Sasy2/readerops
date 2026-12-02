import type { Metadata } from "next";
import type { ReactNode } from "react";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { CheckIcon } from "@/components/ui/icons";
import { Input } from "@/components/ui/Input";
import { Select } from "@/components/ui/Select";
import {
  EmptyState,
  ErrorState,
  LoadingState,
  OfflineState,
} from "@/components/ui/StateMessage";
import { StepIndicator } from "@/components/ui/StepIndicator";
import { ApiErrorDemo, LoadingButtonDemo, ToastDemo } from "./Demos";

export const metadata: Metadata = {
  title: "Components · ReaderOps",
  robots: { index: false },
};

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="flex flex-col gap-4">
      <h2 className="text-title font-semibold">{title}</h2>
      {children}
    </section>
  );
}

/** Every shared UI component and state on one page, for review (#63). Contains no real data. */
export default function ComponentsPage() {
  return (
    <main className="mx-auto flex w-full max-w-reading flex-col gap-10 px-gutter py-section">
      <header className="flex flex-col gap-2">
        <h1 className="text-display font-semibold">Components</h1>
        <p className="text-ink-muted">
          Shared building blocks from{" "}
          <code className="font-mono">src/components/ui</code>.
        </p>
      </header>

      <Section title="Button">
        <Button>Start near vision screening</Button>
        <Button variant="tinted">View customer history</Button>
        <Button icon={<CheckIcon />}>Confirm allocation</Button>
        <LoadingButtonDemo />
        <Button variant="danger">Deactivate distributor</Button>
        <div className="flex flex-col gap-3 rounded-card bg-accent p-gutter">
          <p className="text-surface">Inverse, on an accent background:</p>
          <Button variant="inverse">I am ready</Button>
        </div>
      </Section>

      <Section title="Input">
        <Input label="Customer name" name="customerName" autoComplete="off" />
        <Input
          label="Phone number"
          name="phone"
          type="tel"
          inputMode="tel"
          hint="For example 024 123 4567"
        />
        <Input
          label="Phone number"
          name="phoneWithError"
          type="tel"
          defaultValue="024 12"
          error="Enter a 10-digit phone number"
        />
      </Section>

      <Section title="Select">
        <Select label="Region" name="region" defaultValue="">
          <option value="" disabled>
            Choose a region
          </option>
          <option>Greater Accra</option>
          <option>Ashanti</option>
          <option>Eastern</option>
        </Select>
        <Select
          label="Lens power"
          name="lensPower"
          error="Choose a lens power"
          defaultValue=""
        >
          <option value="" disabled>
            Choose a power
          </option>
          <option>+1.00</option>
          <option>+1.50</option>
          <option>+2.00</option>
        </Select>
      </Section>

      <Section title="Card">
        <Card className="flex flex-col gap-1">
          <h3 className="text-heading font-semibold">Ama Mensah</h3>
          <p className="text-label text-ink-muted">
            Last screening: 12 Nov 2026
          </p>
        </Card>
      </Section>

      <Section title="Step indicator">
        <StepIndicator current={2} total={5} label="Health questions" />
        <StepIndicator current={5} total={5} />
      </Section>

      <Section title="Toast">
        <ToastDemo />
        <ApiErrorDemo />
      </Section>

      <Section title="States">
        <Card>
          <LoadingState />
        </Card>
        <Card>
          <EmptyState
            title="No customers yet"
            message="Customers you register will appear here."
            action={<Button>Register a customer</Button>}
          />
        </Card>
        <Card>
          <ErrorState action={<Button>Try again</Button>} />
        </Card>
        <Card>
          <OfflineState action={<Button variant="tinted">Try again</Button>} />
        </Card>
      </Section>
    </main>
  );
}
