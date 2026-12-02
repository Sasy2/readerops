import { afterEach, describe, expect, it, vi } from "vitest";
import { apiRequest } from "./api";
import {
  getConnectivity,
  reportNetworkFailure,
  reportNetworkSuccess,
  subscribeToConnectivity,
} from "./connectivity";

afterEach(() => {
  reportNetworkSuccess();
  vi.unstubAllGlobals();
  vi.unstubAllEnvs();
});

describe("connectivity (#64)", () => {
  it("is offline whenever the browser says so", () => {
    vi.stubGlobal("navigator", { onLine: false });
    expect(getConnectivity()).toBe("offline");
  });

  it("is unreachable after a failed request while the browser claims to be online", () => {
    vi.stubGlobal("navigator", { onLine: true });
    reportNetworkFailure();
    expect(getConnectivity()).toBe("unreachable");

    reportNetworkSuccess();
    expect(getConnectivity()).toBe("online");
  });

  it("notifies subscribers only when the state changes", () => {
    const listener = vi.fn();
    const unsubscribe = subscribeToConnectivity(listener);

    reportNetworkFailure();
    reportNetworkFailure();
    reportNetworkSuccess();
    unsubscribe();
    reportNetworkFailure();

    expect(listener).toHaveBeenCalledTimes(2);
  });

  it("is set by the API client: a lost connection fails, any response recovers", async () => {
    vi.stubEnv("NEXT_PUBLIC_API_URL", "http://api.test");
    vi.stubGlobal("navigator", { onLine: true });
    const fetchMock = vi.fn<typeof fetch>();
    vi.stubGlobal("fetch", fetchMock);

    fetchMock.mockRejectedValueOnce(new TypeError("Failed to fetch"));
    await apiRequest("/api/health").catch(() => undefined);
    expect(getConnectivity()).toBe("unreachable");

    // Even an error response proves the connection works again.
    fetchMock.mockResolvedValueOnce(new Response(null, { status: 404 }));
    await apiRequest("/api/missing").catch(() => undefined);
    expect(getConnectivity()).toBe("online");
  });
});
