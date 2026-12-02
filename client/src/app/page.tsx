import { ServerStatus } from "@/components/ServerStatus";
import { ButtonLink } from "@/components/ui/ButtonLink";

/**
 * Home: until sign-in exists, links to both sides of the app.
 * #84 replaces this with a redirect by role after sign-in.
 */
export default function Home() {
  return (
    <main
      id="main"
      className="mx-auto flex w-full max-w-reading flex-1 flex-col justify-center gap-section px-gutter py-section"
    >
      <div className="flex flex-col gap-2">
        <h1 className="text-display font-semibold">ReaderOps</h1>
        <p className="text-ink-muted">
          Near vision screening and reading glasses distribution.
        </p>
      </div>
      <div className="flex flex-col gap-3">
        <ButtonLink href="/app">Distributor app</ButtonLink>
        <ButtonLink href="/admin" variant="tinted">
          Admin
        </ButtonLink>
      </div>
      <ServerStatus />
    </main>
  );
}
