import { AuthApiError, AuthRetryableFetchError } from "@supabase/auth-js";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

// A stand-in for Supabase's GoTrueClient, so the tests never reach the network.
const fake = vi.hoisted(() => ({
  session: null as null | { access_token: string; user: { id: string } },
  sessionError: null as unknown,
  signInWithPassword: vi.fn(),
  signOut: vi.fn(),
}));

vi.mock("@supabase/auth-js", async (importOriginal) => {
  const actual = await importOriginal<typeof import("@supabase/auth-js")>();
  class GoTrueClient {
    getSession = async () => ({
      data: { session: fake.session },
      error: fake.sessionError,
    });
    signInWithPassword = fake.signInWithPassword;
    signOut = fake.signOut;
    onAuthStateChange = () => ({
      data: { subscription: { unsubscribe: () => undefined } },
    });
  }
  return { ...actual, GoTrueClient };
});

const { getSession, getUser, signInAdmin, signInDistributor, signOut } =
  await import("./auth");

const fetchMock = vi.fn<typeof fetch>();

beforeEach(() => {
  vi.stubGlobal("window", {});
  vi.stubGlobal("fetch", fetchMock);
  vi.stubEnv("NEXT_PUBLIC_API_URL", "http://api.test");
  vi.stubEnv("NEXT_PUBLIC_SUPABASE_URL", "http://supabase.test");
  vi.stubEnv("NEXT_PUBLIC_SUPABASE_ANON_KEY", "anon-key");
});

afterEach(async () => {
  fake.session = null;
  fake.sessionError = null;
  await signOut();
  vi.clearAllMocks();
  vi.unstubAllGlobals();
  vi.unstubAllEnvs();
});

async function failure(promise: Promise<unknown>) {
  try {
    await promise;
  } catch (error) {
    return (error as { reason: string }).reason;
  }
  throw new Error("expected sign-in to fail");
}

describe("signInDistributor", () => {
  it("signs in with the phone's internal login and the PIN as password", async () => {
    fake.signInWithPassword.mockResolvedValue({
      data: { session: { access_token: "t", user: { id: "u1" } } },
      error: null,
    });

    await signInDistributor("024 123 4567", "123456");

    expect(fake.signInWithPassword).toHaveBeenCalledWith({
      email: "233241234567@phone.readerops.invalid",
      password: "123456",
    });
  });

  it("refuses a number that is not a Ghana phone without calling Supabase", async () => {
    expect(await failure(signInDistributor("12345", "123456"))).toBe(
      "invalid_phone",
    );
    expect(fake.signInWithPassword).not.toHaveBeenCalled();
  });
});

describe("sign-in failures", () => {
  it.each([
    [
      new AuthApiError("Invalid login", 400, "invalid_credentials"),
      "wrong_credentials",
    ],
    [new AuthApiError("Banned", 400, "user_banned"), "deactivated"],
    [
      new AuthApiError("Slow down", 429, "over_request_rate_limit"),
      "too_many_attempts",
    ],
    [new AuthRetryableFetchError("Failed to fetch", 0), "network_error"],
  ])("maps %s to %s", async (error, reason) => {
    fake.signInWithPassword.mockResolvedValue({
      data: { session: null },
      error,
    });
    expect(await failure(signInAdmin("admin@example.org", "secret1"))).toBe(
      reason,
    );
  });
});

describe("getUser", () => {
  it("is null when signed out, without calling the API", async () => {
    expect(await getUser()).toBeNull();
    expect(fetchMock).not.toHaveBeenCalled();
  });

  it("loads /api/me with the access token and caches it for the same user", async () => {
    fake.session = { access_token: "token-1", user: { id: "u1" } };
    fetchMock.mockResolvedValue(
      new Response(
        JSON.stringify({
          data: {
            id: "u1",
            full_name: "Ama",
            role: "distributor",
            status: "active",
          },
        }),
        { status: 200 },
      ),
    );

    expect((await getUser())?.role).toBe("distributor");
    expect(await getUser()).toMatchObject({ full_name: "Ama" });

    expect(fetchMock).toHaveBeenCalledTimes(1);
    const headers = fetchMock.mock.calls[0][1]?.headers as Record<
      string,
      string
    >;
    expect(headers.Authorization).toBe("Bearer token-1");
  });
});

describe("CAPTCHA (#151)", () => {
  it("sends the Turnstile token to Supabase with the sign-in", async () => {
    fake.signInWithPassword.mockResolvedValue({
      data: { session: { access_token: "t", user: { id: "u1" } } },
      error: null,
    });
    await signInAdmin("abena@example.org", "secret", "turnstile-token");

    expect(fake.signInWithPassword).toHaveBeenCalledWith({
      email: "abena@example.org",
      password: "secret",
      options: { captchaToken: "turnstile-token" },
    });
  });

  it("reports a refused CAPTCHA as captcha_failed", async () => {
    fake.signInWithPassword.mockResolvedValue({
      data: { session: null },
      error: new AuthApiError(
        "captcha protection: request disallowed",
        400,
        "captcha_failed",
      ),
    });

    expect(
      await failure(signInDistributor("024 123 4567", "123456", "t")),
    ).toBe("captcha_failed");
  });
});

describe("getSession offline (#84, D-03)", () => {
  const saved = (refreshedAgoMs: number) => {
    const refreshedAtS = Math.floor((Date.now() - refreshedAgoMs) / 1000);
    return {
      access_token: "old-token",
      refresh_token: "refresh",
      user: { id: "d1" },
      expires_in: 3600,
      expires_at: refreshedAtS + 3600,
    };
  };
  const savedAs = (session: object) =>
    vi.stubGlobal("window", {
      localStorage: { getItem: () => JSON.stringify(session) },
    });

  it("keeps the saved session when the refresh fails because the phone is offline", async () => {
    const session = saved(2 * 24 * 3600 * 1000); // refreshed 2 days ago
    savedAs(session);
    fake.sessionError = new AuthRetryableFetchError("offline", 0);

    expect(await getSession()).toEqual(session);
  });

  it("signs out after 7 days offline", async () => {
    savedAs(saved(8 * 24 * 3600 * 1000));
    fake.sessionError = new AuthRetryableFetchError("offline", 0);

    expect(await getSession()).toBeNull();
  });

  it("does not keep a session that Supabase rejected", async () => {
    savedAs(saved(60 * 1000));
    fake.sessionError = new AuthApiError(
      "invalid refresh token",
      400,
      "refresh_token_not_found",
    );

    expect(await getSession()).toBeNull();
  });
});
