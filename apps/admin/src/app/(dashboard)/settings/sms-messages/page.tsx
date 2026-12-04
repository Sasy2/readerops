import type { Metadata } from "next";
import { BackLink } from "@/components/admin/BackLink";
import { SmsLog } from "./SmsLog";
import { PageHeader } from "@/components/admin/Page";

export const metadata: Metadata = { title: "SMS log · ReaderOps" };

/** /settings/sms-messages (#232, A-58): every SMS sent and whether it went. Read only. */
export default function SmsMessagesPage() {
  return (
    <>
      <BackLink href="/settings">Settings</BackLink>
      <PageHeader
        section="settings"
        title="SMS log"
        description="Every text message ReaderOps sent to customers and distributors, and whether it went. Phone numbers are never shown."
      />
      <SmsLog />
    </>
  );
}
