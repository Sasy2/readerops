import type { Metadata } from "next";
import { ButtonLink } from "@/components/ui/ButtonLink";

export const metadata: Metadata = { title: "Home · ReaderOps" };

/** /app: placeholder distributor home until the app shell lands (#90). */
export default function DistributorHomePage() {
  return (
    <>
      <h1 className="text-title font-semibold">Distributor home</h1>
      <p className="text-ink-muted">
        Customers, stock, sales and earnings will appear here.
      </p>
      <ButtonLink href="/test">Start near vision screening</ButtonLink>
      <ButtonLink href="/admin" variant="tinted">
        Go to admin
      </ButtonLink>
    </>
  );
}
