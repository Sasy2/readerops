/**
 * SMS templates (#103, A-57): the six texts the server sends, editable by admins. Shapes and
 * limits follow docs/api.md > SMS templates.
 */

export type SmsTemplate = {
  key: string;
  recipient: "customer" | "distributor";
  body: string;
  /** The {placeholders} this template may use. */
  placeholders: string[];
  /** False while the default text is in use. */
  edited: boolean;
  updated_at: string | null;
};

const TITLES: Record<string, { title: string; when: string }> = {
  receipt: {
    title: "Receipt",
    when: "Sent to a customer after they buy glasses",
  },
  referral: {
    title: "Referral",
    when: "Sent to a customer referred to eye care",
  },
  reminder: {
    title: "Referral reminder",
    when: "Sent when a referral is still open",
  },
  second_pair_offer: {
    title: "Second pair offer",
    when: "Sent to offer a customer another pair",
  },
  aftercare: { title: "Aftercare", when: "Sent some time after a sale" },
  repayment_receipt: {
    title: "Repayment receipt",
    when: "Sent to a distributor when their repayment is recorded",
  },
};

/** Every template key, in the order admins see them. */
export const TEMPLATE_KEYS = Object.keys(TITLES);

export function templateTitle(key: string): { title: string; when: string } {
  return TITLES[key] ?? { title: key.replaceAll("_", " "), when: "" };
}

/** Two SMS parts: the server's limit. */
export const MAX_SMS_LENGTH = 306;
/** One standard SMS. */
const ONE_PART = 160;

/** "120 of 306 characters, 1 SMS". */
export function lengthNote(body: string): string {
  const parts = body.length <= ONE_PART ? 1 : 2;
  return `${body.length} of ${MAX_SMS_LENGTH} characters, ${parts} SMS`;
}

/** Same rules as the server: not empty, two SMS at most, only this template's placeholders. */
export function templateError(
  body: string,
  placeholders: string[],
): string | undefined {
  if (!body.trim()) return "Write the message";
  if (body.length > MAX_SMS_LENGTH)
    return `Use ${MAX_SMS_LENGTH} characters or fewer (two SMS)`;
  const unknown = [...body.matchAll(/\{(\w+)\}/g)]
    .map((match) => match[1])
    .filter((name) => !placeholders.includes(name));
  if (unknown.length) return `This message cannot use {${unknown[0]}}`;
  return undefined;
}
