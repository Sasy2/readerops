"use client";

import { usePathname, useRouter, useSearchParams } from "next/navigation";
import {
  useEffect,
  useEffectEvent,
  useState,
  type ComponentProps,
} from "react";
import { ApiError, apiRequest } from "@readerops/core/api";
import { todayIso } from "@readerops/core/formatDate";
import { ApiDataError } from "@readerops/ui/ApiData";
import { Button } from "@readerops/ui/Button";
import { Group, Row } from "@readerops/ui/Group";
import { SegmentedControl } from "@readerops/ui/SegmentedControl";
import { ErrorState, LoadingState } from "@readerops/ui/StateMessage";
import { TopModal } from "@readerops/ui/TopModal";
import { CustomerCard } from "@/components/customers/CustomerCard";
import { CustomerSearch } from "@/components/customers/CustomerSearch";
import { RegisterCustomer } from "@/components/customers/RegisterCustomer";
import type { Customer as ServerCustomer } from "@/lib/customer";
import { idFromParam } from "@/lib/idParam";
import { rememberCustomer, rememberedCustomer } from "@/lib/selectedCustomer";
import { ScreenFrame } from "../components/ScreenFrame";
import { startScreening, type StepProps } from "../flow";
import type { Customer, Sex } from "../types";

const INPUT =
  "min-h-11 flex-1 bg-transparent text-right text-ink outline-none placeholder:text-ink-subtle";

/** `phone` is the number searched for, or null when the customer was opened another way. */
type Chosen = { customer: ServerCustomer; phone: string | null; today: string };
type Mode =
  | { kind: "find" }
  | { kind: "register"; phone: string; today: string }
  | { kind: "offline" };

/**
 * Who is being screened (D-05: a selected customer). Nothing starts until a customer is chosen:
 * picked from my customers, found by phone, or registered with consent (#105). The choice goes
 * in the URL (`/test?customer=42`), so a reload comes back to the same customer. Without
 * internet the distributor types the details instead (D-36), and they stay on this phone.
 * S-20: we record the date of birth, not only the age.
 */
export function CustomerStep(props: StepProps) {
  const router = useRouter();
  const pathname = usePathname();
  const idInUrl = idFromParam(useSearchParams().get("customer"));
  // The URL decides who is chosen: buttons only change the URL, and this screen follows it.
  // Changing both at once raced (the screen re-opened the old customer before the URL changed).
  const [mode, setMode] = useState<Mode>({ kind: "find" });
  const [opened, setOpened] = useState<Chosen | null>(null);

  // Read the clock on a tap or a load, never during render: Next.js prerenders this page.
  const open = (customer: ServerCustomer, phone: string | null) =>
    setOpened({ customer, phone, today: todayIso() });

  function choose(customer: ServerCustomer, phone: string | null) {
    rememberCustomer(customer);
    open(customer, phone);
    setMode({ kind: "find" });
    router.replace(`${pathname}?customer=${customer.id}`, { scroll: false });
  }

  function chooseAnother() {
    setMode({ kind: "find" });
    router.replace(pathname, { scroll: false });
  }

  // Offline, the customer is typed in and has no server id: drop any `?customer=` from the URL.
  function goOffline() {
    setMode({ kind: "offline" });
    router.replace(pathname, { scroll: false });
  }

  function begin(customer: Customer) {
    props.update({ ...startScreening(), customer });
    props.next();
  }

  const frame = {
    holder: "distributor" as const,
    step: props.step,
    totalSteps: props.totalSteps,
    title: "New screening",
  };

  // Registering or typing in offline: those screens own the step until they finish.
  if (mode.kind === "find" && idInUrl !== null) {
    // The customer in the URL, once opened. Hidden pages may come back for another one.
    if (opened?.customer.id === idInUrl) {
      return (
        <ChosenCustomer
          frame={frame}
          chosen={opened}
          onBegin={begin}
          onChooseAnother={chooseAnother}
        />
      );
    }
    // A reload, or Start screening on the Customers page: open the customer in the URL.
    return (
      <ScreenFrame {...frame}>
        <OpenCustomer
          key={idInUrl}
          id={idInUrl}
          onOpen={(customer) => open(customer, null)}
          onOffline={goOffline}
          onChooseAnother={chooseAnother}
        />
      </ScreenFrame>
    );
  }

  switch (mode.kind) {
    case "register":
      return (
        <ScreenFrame {...frame}>
          <RegisterCustomer
            phone={mode.phone}
            today={mode.today}
            onCancel={() => setMode({ kind: "find" })}
            onSaved={choose}
            onAlreadyRegistered={choose}
          />
        </ScreenFrame>
      );

    case "offline":
      return (
        <OfflineCustomer {...props} onBegin={begin} onRetry={chooseAnother} />
      );

    case "find":
      return (
        <ScreenFrame
          {...frame}
          subtitle="Choose the customer first. Then the screening starts."
        >
          <CustomerSearch
            onSelect={choose}
            onRegister={(phone) =>
              setMode({ kind: "register", phone, today: todayIso() })
            }
            onCannotSearch={goOffline}
          />
        </ScreenFrame>
      );
  }
}

/** "Check this is the right customer", then the screening begins. */
function ChosenCustomer({
  frame,
  chosen: { customer, phone, today },
  onBegin,
  onChooseAnother,
}: {
  frame: Pick<
    ComponentProps<typeof ScreenFrame>,
    "holder" | "step" | "totalSteps" | "title"
  >;
  chosen: Chosen;
  onBegin: (customer: Customer) => void;
  onChooseAnother: () => void;
}) {
  return (
    <ScreenFrame
      {...frame}
      subtitle="Check this is the right customer."
      actions={
        <>
          <Button
            onClick={() =>
              onBegin({
                id: customer.id,
                name: customer.name ?? "",
                dateOfBirth: customer.date_of_birth,
                sex: customer.sex,
              })
            }
          >
            Continue
          </Button>
          <Button variant="tinted" onClick={onChooseAnother}>
            Choose another customer
          </Button>
        </>
      }
    >
      <CustomerCard customer={customer} phone={phone} today={today} />
    </ScreenFrame>
  );
}

/**
 * Opens the customer in `/test?customer={id}`: the copy this tab remembers, or else one of my
 * own customers from GET /api/distributor/customers/{id}.
 */
function OpenCustomer({
  id,
  onOpen,
  onOffline,
  onChooseAnother,
}: {
  id: number;
  onOpen: (customer: ServerCustomer) => void;
  onOffline: () => void;
  onChooseAnother: () => void;
}) {
  const [failure, setFailure] = useState<unknown>(null);
  const [attempt, setAttempt] = useState(0);
  // Effect events: the parent's latest callbacks, without re-running the load on every render.
  const open = useEffectEvent(onOpen);
  const offline = useEffectEvent(onOffline);

  useEffect(() => {
    const remembered = rememberedCustomer(id);
    if (remembered) return open(remembered);

    let current = true;
    apiRequest<{ data: ServerCustomer }>(`/api/distributor/customers/${id}`)
      .then(({ data }) => current && open(data))
      .catch((error: unknown) => {
        if (!current) return;
        if (error instanceof ApiError && error.code === "network_error")
          return offline();
        setFailure(error);
      });
    return () => {
      current = false;
    };
  }, [id, attempt]);

  if (!failure) return <LoadingState title="Opening the customer…" />;

  // 403 (another distributor's customer, opened in a new tab) or 404: choose again.
  const gone =
    failure instanceof ApiError &&
    (failure.code === "forbidden" || failure.code === "not_found");
  return gone ? (
    <ErrorState
      title="This customer can't be opened"
      message="Find them again by name or phone number."
      action={
        <Button variant="tinted" onClick={onChooseAnother}>
          Find the customer
        </Button>
      }
    />
  ) : (
    <ApiDataError
      title="Could not open the customer"
      error={failure}
      onRetry={() => {
        setFailure(null);
        setAttempt((count) => count + 1);
      }}
    />
  );
}

/**
 * D-36: the screening still works offline. The customer is typed in and kept on this phone only;
 * registering them needs the server (offline registration waits for the queue, #107).
 */
function OfflineCustomer({
  record,
  step,
  totalSteps,
  onBegin,
  onRetry,
}: StepProps & {
  onBegin: (customer: Customer) => void;
  onRetry: () => void;
}) {
  const [name, setName] = useState(record.customer.name);
  const [dateOfBirth, setDateOfBirth] = useState(record.customer.dateOfBirth);
  const [sex, setSex] = useState<Sex>(record.customer.sex);
  const [problem, setProblem] = useState<{
    title: string;
    message: string;
  } | null>(null);
  const ready = name.trim().length > 0 && dateOfBirth !== "";

  const start = () => {
    // The shared Button has no disabled state (#63): say what is missing instead.
    if (!ready) {
      setProblem({
        title: "Add the customer's details",
        message: "Enter the customer's full name and date of birth.",
      });
      return;
    }
    // Checked on tap, not during render: Next.js prerenders this page, so no clock reads there.
    if (dateOfBirth > todayIso()) {
      setProblem({
        title: "Check the date of birth",
        message: "The date of birth is in the future. Check the year.",
      });
      return;
    }
    onBegin({ name: name.trim(), dateOfBirth, sex });
  };

  return (
    <ScreenFrame
      holder="distributor"
      step={step}
      totalSteps={totalSteps}
      title="New screening"
      subtitle="No internet, so the customer can't be found. Enter their details: they stay on this phone."
      actions={
        <>
          <Button onClick={start}>Continue</Button>
          <Button variant="tinted" onClick={onRetry}>
            Try finding them again
          </Button>
        </>
      }
    >
      <Group header="Customer">
        <Row>
          <label htmlFor="name" className="shrink-0">
            Name
          </label>
          <input
            id="name"
            className={INPUT}
            placeholder="Full name"
            value={name}
            onChange={(e) => setName(e.target.value)}
            autoComplete="off"
          />
        </Row>
        <Row>
          <label htmlFor="dob" className="shrink-0">
            Date of birth
          </label>
          <input
            id="dob"
            className={INPUT}
            type="date"
            value={dateOfBirth}
            aria-invalid={problem !== null}
            onChange={(e) => {
              setDateOfBirth(e.target.value);
              setProblem(null);
            }}
          />
        </Row>
        <Row>
          <span className="shrink-0">Sex</span>
          <div className="ml-auto w-44">
            <SegmentedControl
              label="Sex"
              value={sex}
              onChange={setSex}
              options={[
                { value: "female", label: "Female" },
                { value: "male", label: "Male" },
              ]}
            />
          </div>
        </Row>
      </Group>
      {problem && (
        <TopModal
          title={problem.title}
          message={problem.message}
          onClose={() => setProblem(null)}
        />
      )}
    </ScreenFrame>
  );
}
