import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import {
  ApiError,
  apiDownload,
  apiRequest,
  checkServerHealth,
  setAccessTokenProvider,
} from "./api";
import { apiErrorMessage } from "./apiErrorMessage";

const fetchMock = vi.fn<typeof fetch>();

function jsonResponse(
  status: number,
  body: unknown,
  headers: Record<string, string> = {},
) {
  return new Response(body === undefined ? null : JSON.stringify(body), {
    status,
    headers: { "Content-Type": "application/json", ...headers },
  });
}

/** Never answers; rejects like fetch does when the signal is or becomes aborted. */
function hangUntilAborted(_url: RequestInfo | URL, init?: RequestInit) {
  return new Promise<Response>((_resolve, reject) => {
    const abort = () => reject(new DOMException("Aborted", "AbortError"));
    if (init?.signal?.aborted) abort();
    init?.signal?.addEventListener("abort", abort);
  });
}

async function caught(promise: Promise<unknown>): Promise<ApiError> {
  try {
    await promise;
  } catch (error) {
    return error as ApiError;
  }
  throw new Error("expected the request to fail");
}

beforeEach(() => {
  vi.stubEnv("NEXT_PUBLIC_API_URL", "http://api.test/");
  vi.stubGlobal("fetch", fetchMock);
});

afterEach(() => {
  fetchMock.mockReset();
  vi.unstubAllEnvs();
  vi.unstubAllGlobals();
  vi.useRealTimers();
  setAccessTokenProvider(null);
});

describe("apiRequest", () => {
  it("sends JSON with a request id and returns the parsed body", async () => {
    fetchMock.mockResolvedValue(jsonResponse(200, { id: 7 }));

    const result = await apiRequest<{ id: number }>("/api/customers", {
      method: "POST",
      body: { name: "Ama" },
    });

    expect(result).toEqual({ id: 7 });
    const [url, init] = fetchMock.mock.calls[0];
    expect(url).toBe("http://api.test/api/customers"); // trailing slash trimmed
    expect(init?.body).toBe('{"name":"Ama"}');
    const headers = init?.headers as Record<string, string>;
    expect(headers["Content-Type"]).toBe("application/json");
    expect(headers["X-Request-Id"]).toMatch(/^[0-9a-f-]{36}$/);
  });

  it("sends the access token as a bearer token", async () => {
    setAccessTokenProvider(() => "token-123");
    fetchMock.mockResolvedValue(jsonResponse(200, {}));

    await apiRequest("/api/me");

    const headers = fetchMock.mock.calls[0][1]?.headers as Record<
      string,
      string
    >;
    expect(headers.Authorization).toBe("Bearer token-123");
  });

  it("returns null for an empty 204 response", async () => {
    fetchMock.mockResolvedValue(new Response(null, { status: 204 }));
    expect(await apiRequest("/api/auth/logout", { method: "POST" })).toBeNull();
  });

  it("turns the server's error shape into an ApiError", async () => {
    fetchMock.mockResolvedValue(
      jsonResponse(422, {
        error: {
          code: "validation_failed",
          message: "Some fields are not valid.",
          details: { phone: ["The phone field is required."] },
          request_id: "server-req-1",
        },
      }),
    );

    const error = await caught(
      apiRequest("/api/customers", { method: "POST", body: {} }),
    );

    expect(error).toBeInstanceOf(ApiError);
    expect(error.status).toBe(422);
    expect(error.code).toBe("validation_failed");
    expect(error.details).toEqual({ phone: ["The phone field is required."] });
    expect(error.requestId).toBe("server-req-1");
  });

  it("reads Retry-After on 429", async () => {
    fetchMock.mockResolvedValue(
      jsonResponse(
        429,
        {
          error: {
            code: "too_many_requests",
            message: "Too many requests.",
            details: null,
            request_id: "r",
          },
        },
        { "Retry-After": "30" },
      ),
    );

    const error = await caught(apiRequest("/api/customers"));
    expect(error.retryAfterSeconds).toBe(30);
  });

  it("falls back to a status-based code when the body is not the error shape", async () => {
    fetchMock.mockResolvedValue(
      new Response("<html>Bad gateway</html>", { status: 502 }),
    );

    const error = await caught(apiRequest("/api/customers"));
    expect(error.code).toBe("server_error");
    expect(error.status).toBe(502);
  });

  it("reports a lost connection as network_error", async () => {
    fetchMock.mockRejectedValue(new TypeError("Failed to fetch"));

    const error = await caught(apiRequest("/api/customers"));
    expect(error.code).toBe("network_error");
    expect(error.status).toBe(0);
  });

  it("gives up after the timeout and reports timeout", async () => {
    vi.useFakeTimers();
    fetchMock.mockImplementation(hangUntilAborted);

    const pending = caught(apiRequest("/api/customers", { timeoutMs: 1000 }));
    await vi.advanceTimersByTimeAsync(1000);

    expect((await pending).code).toBe("timeout");
  });

  it("rethrows the caller's own abort instead of reporting an error", async () => {
    fetchMock.mockImplementation(hangUntilAborted);
    const controller = new AbortController();

    const pending = apiRequest("/api/customers", { signal: controller.signal });
    controller.abort();

    await expect(pending).rejects.toMatchObject({ name: "AbortError" });
  });
});

describe("apiDownload (#116, A-35)", () => {
  const CSV = "metric,value\r\nscreenings.total,240\r\n";

  it("sends the bearer token and returns the file", async () => {
    setAccessTokenProvider(async () => "admin-token");
    fetchMock.mockResolvedValue(
      new Response(CSV, {
        status: 200,
        headers: { "Content-Type": "text/csv; charset=UTF-8" },
      }),
    );

    const file = await apiDownload("/api/admin/metrics/usage?format=csv");

    const [url, init] = fetchMock.mock.calls[0];
    const headers = init?.headers as Record<string, string>;
    expect(url).toBe("http://api.test/api/admin/metrics/usage?format=csv");
    expect(headers.Authorization).toBe("Bearer admin-token");
    expect(headers.Accept).toContain("text/csv");
    expect(await file.text()).toBe(CSV);
  });

  it("throws the server's error like apiRequest does", async () => {
    fetchMock.mockResolvedValue(
      jsonResponse(403, {
        error: {
          code: "forbidden",
          message: "This action is unauthorized.",
          details: null,
          request_id: "req-1",
        },
      }),
    );

    const error = await caught(apiDownload("/api/admin/metrics/usage"));
    expect(error).toBeInstanceOf(ApiError);
    expect(error.code).toBe("forbidden");
  });
});

describe("checkServerHealth", () => {
  it("is online on 200, degraded on 503 and offline with no answer", async () => {
    fetchMock.mockResolvedValueOnce(jsonResponse(200, { status: "ok" }));
    expect(await checkServerHealth()).toBe("online");

    fetchMock.mockResolvedValueOnce(
      jsonResponse(503, { status: "degraded", database: "error" }),
    );
    expect(await checkServerHealth()).toBe("degraded");

    fetchMock.mockRejectedValueOnce(new TypeError("Failed to fetch"));
    expect(await checkServerHealth()).toBe("offline");
  });
});

describe("apiErrorMessage", () => {
  const error = (code: ApiError["code"], message = "Server says no.") =>
    new ApiError({ status: 500, code, message, requestId: "9f1c2a4e-1234" });

  it("blames the internet only when the device says it is offline", () => {
    vi.stubGlobal("navigator", { onLine: false });
    expect(apiErrorMessage(error("network_error"))).toBe(
      "No internet. Try again when you are connected.",
    );

    vi.stubGlobal("navigator", { onLine: true });
    expect(apiErrorMessage(error("network_error"))).toBe(
      "Cannot reach the server. Try again soon.",
    );
  });

  it("uses plain words for a timeout", () => {
    expect(apiErrorMessage(error("timeout"))).toBe(
      "The server is taking too long. Try again.",
    );
  });

  it("adds a short reference to server faults", () => {
    expect(apiErrorMessage(error("server_error"))).toBe(
      "Server says no. Ref 9f1c2a4e",
    );
  });

  it("shows the server's message otherwise, and a generic one for unknown errors", () => {
    expect(apiErrorMessage(error("forbidden", "You cannot do that."))).toBe(
      "You cannot do that.",
    );
    expect(apiErrorMessage(new Error("boom"))).toBe(
      "Something went wrong. Try again.",
    );
  });
});
