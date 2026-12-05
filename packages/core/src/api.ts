import { reportNetworkFailure, reportNetworkSuccess } from "./connectivity";
import { apiBaseUrl } from "./env";

/**
 * The one way the client calls the Laravel API (#65).
 *
 * JSON in and out, a timeout, an X-Request-Id on every call, and every failure turned into
 * an `ApiError` with the server's error shape (docs/api.md > Errors). Lost connections and
 * timeouts become ApiErrors too, so screens handle all failures in one place.
 *
 * Nothing is retried here: repeating a write (a sale, a screening) is only safe through the
 * offline queue's idempotency keys (#107, X-06).
 */

/** Long enough for rural 2G/3G, short enough that a dead request does not hang the screen. */
export const DEFAULT_TIMEOUT_MS = 15_000;

/** Codes the server returns (docs/api.md), plus three the client adds for failures it sees itself. */
export type ApiErrorCode =
  | "bad_request"
  | "unauthenticated"
  | "forbidden"
  | "not_found"
  | "method_not_allowed"
  | "conflict"
  | "validation_failed"
  | "too_many_requests"
  | "server_error"
  | "service_unavailable"
  | "network_error" // client: no connection, DNS failure or CORS block
  | "timeout" // client: no answer within the timeout
  | "invalid_response"; // client: the response was not the JSON we expected

export class ApiError extends Error {
  /** HTTP status, or 0 when no response arrived (network_error, timeout). */
  readonly status: number;
  /** Stable code to branch on. Never branch on `message`. */
  readonly code: ApiErrorCode;
  /** Field errors for validation_failed (`{ field: [messages] }`), otherwise null. */
  readonly details: Record<string, string[]> | null;
  /** Ties this failure to the server logs (#5). Always set: we send one with every request. */
  readonly requestId: string;
  /** Seconds to wait before trying again, from the Retry-After header on 429. */
  readonly retryAfterSeconds: number | null;

  constructor(init: {
    status: number;
    code: ApiErrorCode;
    message: string;
    details?: Record<string, string[]> | null;
    requestId: string;
    retryAfterSeconds?: number | null;
  }) {
    super(init.message);
    this.name = "ApiError";
    this.status = init.status;
    this.code = init.code;
    this.details = init.details ?? null;
    this.requestId = init.requestId;
    this.retryAfterSeconds = init.retryAfterSeconds ?? null;
  }
}

/** Fallback codes for error responses that do not carry the server's error shape (e.g. a proxy page). */
const STATUS_CODES: Record<number, ApiErrorCode> = {
  400: "bad_request",
  401: "unauthenticated",
  403: "forbidden",
  404: "not_found",
  405: "method_not_allowed",
  409: "conflict",
  422: "validation_failed",
  429: "too_many_requests",
  503: "service_unavailable",
};

type AccessTokenProvider = () => string | null | Promise<string | null>;

let accessTokenProvider: AccessTokenProvider | null = null;

/**
 * Lets the auth module (#81) supply the Supabase access token, sent as `Authorization: Bearer`.
 * The API uses bearer tokens, not cookies (server/config/cors.php: supports_credentials false).
 */
export function setAccessTokenProvider(provider: AccessTokenProvider | null) {
  accessTokenProvider = provider;
}

export type RequestOptions = {
  method?: "GET" | "POST" | "PUT" | "PATCH" | "DELETE";
  /** Sent as JSON. */
  body?: unknown;
  /** Defaults to DEFAULT_TIMEOUT_MS. Raise it for large uploads such as the batch sync. */
  timeoutMs?: number;
  /** Cancels the request, e.g. when the screen that asked for it closes. */
  signal?: AbortSignal;
};

/**
 * Calls `path` (e.g. "/api/health") and returns the parsed JSON body.
 * Throws `ApiError` for every failure. A caller's own abort rethrows the browser's AbortError.
 */
export async function apiRequest<T>(
  path: string,
  options: RequestOptions = {},
): Promise<T> {
  const { response, requestId } = await send(path, options, "application/json");
  const data = await readJson(response);
  if (response.ok) return data as T;
  throw toApiError(response, data, requestId);
}

/**
 * GETs a file the API makes, such as a CSV export (A-35), and returns it as a Blob. It needs
 * the same bearer token as any request, so a plain link cannot download it. Failures throw
 * `ApiError` exactly as `apiRequest` does; the server still answers errors in JSON.
 */
export async function apiDownload(
  path: string,
  options: Pick<RequestOptions, "timeoutMs" | "signal"> = {},
): Promise<Blob> {
  const { response, requestId } = await send(
    path,
    options,
    "text/csv, application/json",
  );
  if (response.ok) return response.blob();
  throw toApiError(response, await readJson(response), requestId);
}

/**
 * The request both helpers share: request id, bearer token, timeout and connection reporting.
 * Returns the response whatever its status; network failures and timeouts throw `ApiError`.
 */
async function send(
  path: string,
  {
    method = "GET",
    body,
    timeoutMs = DEFAULT_TIMEOUT_MS,
    signal,
  }: RequestOptions,
  accept: string,
): Promise<{ response: Response; requestId: string }> {
  const requestId = crypto.randomUUID();
  const headers: Record<string, string> = {
    Accept: accept,
    "X-Request-Id": requestId,
  };
  if (body !== undefined) headers["Content-Type"] = "application/json";
  const token = await accessTokenProvider?.();
  if (token) headers.Authorization = `Bearer ${token}`;

  // X-17: AbortSignal.timeout() and AbortSignal.any() are missing on older Chrome for
  // Android (we support 100+), so the timeout and the caller's signal share one controller.
  const controller = new AbortController();
  let timedOut = false;
  const timer = setTimeout(() => {
    timedOut = true;
    controller.abort();
  }, timeoutMs);
  const forwardAbort = () => controller.abort();
  signal?.addEventListener("abort", forwardAbort);

  let response: Response;
  try {
    if (signal?.aborted) controller.abort();
    response = await fetch(`${apiBaseUrl()}${path}`, {
      method,
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
      signal: controller.signal,
    });
  } catch (error) {
    if (timedOut) {
      throw new ApiError({
        status: 0,
        code: "timeout",
        message: "The server took too long to answer.",
        requestId,
      });
    }
    if (signal?.aborted) throw error;
    // #64: a failed request is the only sign of a used-up data bundle, which navigator.onLine misses.
    reportNetworkFailure();
    throw new ApiError({
      status: 0,
      code: "network_error",
      message: "Could not reach the server.",
      requestId,
    });
  } finally {
    clearTimeout(timer);
    signal?.removeEventListener("abort", forwardAbort);
  }

  reportNetworkSuccess(); // any response, even an error, proves the connection works
  return { response, requestId };
}

/** Parses a JSON body; null when there is no body or it is not JSON (e.g. 204, an HTML error page). */
async function readJson(response: Response): Promise<unknown> {
  const text = await response.text();
  if (!text) return null;
  try {
    return JSON.parse(text);
  } catch {
    return null;
  }
}

function toApiError(
  response: Response,
  data: unknown,
  requestId: string,
): ApiError {
  const retryAfter = Number(response.headers.get("Retry-After"));
  const retryAfterSeconds =
    Number.isFinite(retryAfter) && retryAfter > 0 ? retryAfter : null;
  const error = (data as { error?: Partial<ServerError> } | null)?.error;

  if (error?.code && error.message) {
    return new ApiError({
      status: response.status,
      code: error.code,
      message: error.message,
      details: error.details ?? null,
      requestId: error.request_id ?? requestId,
      retryAfterSeconds,
    });
  }

  return new ApiError({
    status: response.status,
    code:
      STATUS_CODES[response.status] ??
      (response.status >= 500 ? "server_error" : "invalid_response"),
    message: "The server could not complete the request.",
    requestId: response.headers.get("X-Request-Id") ?? requestId,
    retryAfterSeconds,
  });
}

type ServerError = {
  code: ApiErrorCode;
  message: string;
  details: Record<string, string[]> | null;
  request_id: string;
};

export type ServerHealth = "online" | "degraded" | "offline";

/**
 * Reads GET /api/health. "degraded" means the API answered but cannot reach the database
 * (503 with `{ status: "degraded" }`); "offline" means no answer at all.
 */
export async function checkServerHealth(
  signal?: AbortSignal,
): Promise<ServerHealth> {
  try {
    await apiRequest<{ status: string }>("/api/health", {
      signal,
      timeoutMs: 8_000,
    });
    return "online";
  } catch (error) {
    if (error instanceof ApiError && error.status > 0) return "degraded";
    if (error instanceof ApiError) return "offline";
    throw error;
  }
}

/** A list the server returns whole: `{ data: [...] }` (docs/api.md). */
export type ApiList<T> = { data: T[] };

/** One page of a paginated list (Laravel's paginator, 50 per page): `{ data, meta }`. */
export type ApiPage<T> = {
  data: T[];
  meta: { current_page: number; last_page: number; total: number };
};
