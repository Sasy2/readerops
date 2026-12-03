/**
 * Ghana phone numbers, and the Supabase login name a distributor's phone becomes (#81).
 *
 * Distributors sign in with phone + PIN, but Supabase password sign-in by phone needs a paid
 * SMS provider. So each distributor's Supabase account uses an internal email built from the
 * phone number, and the PIN is the password. The `.invalid` top-level domain is reserved and
 * can never receive mail, and accounts are created already confirmed (server #14), so no
 * email is ever sent. The server must build the same name when it creates the login
 * (docs/auth.md > Distributor sign-in).
 */

const COUNTRY_CODE = "233";
const LOGIN_DOMAIN = "phone.readerops.invalid";

/**
 * Turns a Ghana number as people type it ("024 123 4567", "+233 24 123 4567", "233241234567")
 * into E.164 ("+233241234567"). Returns null when it is not a Ghana number.
 */
export function normalizeGhanaPhone(input: string): string | null {
  // Same characters as the server's GhanaPhone::normalize (PHP's Unicode \s): JS \s plus
  // U+0085 (next line) and U+180E (Mongolian vowel separator), which JS \s leaves out.
  const digits = input.replace(/[\s\u0085\u180e\-().]/g, "").replace(/^\+/, "");
  if (!/^\d+$/.test(digits)) return null;

  // National numbers are 0 + 9 digits; international ones are 233 + the same 9 digits.
  const national = digits.startsWith(COUNTRY_CODE)
    ? digits.slice(COUNTRY_CODE.length)
    : digits.startsWith("0")
      ? digits.slice(1)
      : null;

  if (national === null || !/^[1-9]\d{8}$/.test(national)) return null;
  return `+${COUNTRY_CODE}${national}`;
}

/** The internal Supabase login for a distributor's phone, e.g. "233241234567@phone.readerops.invalid". */
export function phoneLoginEmail(e164Phone: string): string {
  return `${e164Phone.replace(/^\+/, "")}@${LOGIN_DOMAIN}`;
}
