import type { Metadata } from "next";
import { PageHeader } from "@/components/admin/Page";
import { QualityFlagList } from "./QualityFlagList";

export const metadata: Metadata = { title: "Quality flags · ReaderOps" };

/**
 * /quality-flags (#115, A-44, S-108 to S-116): what the integrity checks raised, newest first,
 * to spot misuse. Each flag about one screening opens it in full (A-36).
 */
export default function QualityFlagsPage() {
  return (
    <>
      <PageHeader
        section="quality-flags"
        title="Quality flags"
        description="Screenings and distributors the checks think a person should look at. A flag never changes a result."
      />
      <QualityFlagList />
    </>
  );
}
