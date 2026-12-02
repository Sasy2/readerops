import type { Metadata } from "next";
import { ButtonLink } from "@/components/ui/ButtonLink";
import { EmptyState } from "@/components/ui/StateMessage";

export const metadata: Metadata = { title: "Page not found · ReaderOps" };

/** Shown for any URL that matches no page, and wherever `notFound()` is called. */
export default function NotFound() {
  return (
    <main id="main" className="flex flex-1 flex-col justify-center">
      <EmptyState
        title="Page not found"
        message="This page does not exist or has moved."
        action={<ButtonLink href="/">Go to home</ButtonLink>}
      />
    </main>
  );
}
