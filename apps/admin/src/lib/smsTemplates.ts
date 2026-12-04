/** SMS templates (#103, A-57): the shape the API returns and the editor's rules. */

/** SmsTemplateResource (docs/api.md > SMS templates). */
export type SmsTemplate = {
  key: string;
  recipient: "customer" | "distributor";
  body: string;
  /** Placeholders this text may use, without braces. */
  placeholders: string[];
  /** False while the default text is in use. */
  edited: boolean;
  updated_at: string | null;
};

/** Same as the server's SmsTemplate::MAX_LENGTH: two SMS parts. */
export const SMS_MAX_LENGTH = 306;

/** Plain names for each template key; an unknown key is shown as words. */
const NAMES: Record<string, string> = {
  receipt: "Sale receipt",
  referral: "Referral to an eye care worker",
  reminder: "Referral reminder",
  second_pair_offer: "Second pair offer",
  aftercare: "Glasses care tips",
  repayment_receipt: "Repayment receipt",
};

export function templateName(key: string): string {
  const words = key.replaceAll("_", " ");
  return NAMES[key] ?? words.charAt(0).toUpperCase() + words.slice(1);
}

/** The placeholder names a text uses, each once, like the server's TemplateText::placeholders. */
export function placeholdersIn(body: string): string[] {
  return [
    ...new Set([...body.matchAll(/\{(\w+)\}/g)].map((match) => match[1])),
  ];
}

/**
 * Checks an edited text before it is sent. A placeholder the sender does not fill would reach
 * the customer as "{name}", so the server refuses it; this says so first, in the same words.
 */
export function smsBodyError(
  body: string,
  allowed: string[],
): string | undefined {
  if (!body.trim()) return "Enter the message text";
  if (body.length > SMS_MAX_LENGTH) {
    return `Use ${SMS_MAX_LENGTH} characters or fewer`;
  }
  const unknown = placeholdersIn(body).filter(
    (name) => !allowed.includes(name),
  );
  if (unknown.length === 0) return undefined;
  const use =
    allowed.length === 0
      ? "This template has no placeholders."
      : `Use only: ${allowed.map((name) => `{${name}}`).join(", ")}.`;
  return `Unknown placeholder ${unknown.map((name) => `{${name}}`).join(", ")}. ${use}`;
}
