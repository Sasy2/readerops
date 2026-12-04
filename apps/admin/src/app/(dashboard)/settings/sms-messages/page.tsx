import type { Metadata } from "next";
import { BackLink } from "@/components/admin/BackLink";
import { SmsLog } from "./SmsLog";

export const metadata: Metadata = { title: "SMS log · ReaderOps" };

/** /settings/sms-messages (#232, A-58): every SMS sent and whether it went. Read only. */
export default function SmsMessagesPage() {
  return (
    <>
      <BackLink href="/settings">Settings</BackLink>
      <div className="flex flex-col gap-1">
        <h1 className="text-title font-semibold">SMS log</h1>
        <p className="max-w-reading text-ink-muted">
          Every text message ReaderOps sent to customers and distributors, and
          whether it went. Phone numbers are never shown.
        </p>
      </div>
      <SmsLog />
    </>
  );
}
